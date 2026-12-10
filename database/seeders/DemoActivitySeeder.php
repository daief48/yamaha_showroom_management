<?php

namespace Database\Seeders;

use App\Enums\InventoryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ServiceStatus;
use App\Models\Address;
use App\Models\Bike;
use App\Models\BikeBooking;
use App\Models\Cart;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\CustomerBike;
use App\Models\Mechanic;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\Service;
use App\Models\TestRideBooking;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\AuditLogger;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\InventoryService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\Payment\PaymentManager;
use App\Services\Payment\VerificationResult;
use App\Services\ServiceBookingService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Realistic six-month history produced THROUGH the real services (CheckoutService, OrderService,
 * ServiceBookingService, PaymentManager, InventoryService) with Carbon test-time travelling, so every
 * timestamp, history row and stock-ledger entry is consistent. Never runs in production.
 */
class DemoActivitySeeder extends Seeder
{
    /** Products deliberately left low / out of stock for the demo (never sold or restocked here). */
    private const PROTECTED_SKUS = ['APX-OL-005', 'APX-GL-003', 'APX-HM-005', 'APX-LG-003', 'APX-BD-002'];

    /** @var list<array{0:Carbon,1:int,2:callable}> */
    private array $events = [];

    private int $seq = 0;

    private Carbon $real;

    private int $failures = 0;

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoActivitySeeder skipped in production.');

            return;
        }
        if (Order::query()->exists()) {
            $this->command?->warn('Demo activity already present; skipping.');

            return;
        }

        Queue::fake(); // do not enqueue notification e-mails for historic events
        mt_srand(20261209);
        $this->real = now()->copy();
        $start = $this->real->copy()->subDays(185);

        $manager = User::where('email', 'manager@apex.test')->firstOrFail();
        $workshop = User::where('email', 'workshop@apex.test')->firstOrFail();
        $admin = User::where('email', 'admin@apex.test')->firstOrFail();
        $demo = User::where('email', 'customer@apex.test')->firstOrFail();
        $customers = User::where('role_id', Role::where('slug', 'customer')->value('id'))->where('id', '!=', $demo->id)->orderBy('id')->get();

        $this->backdateCatalog($start, $customers->concat([$demo]));

        $this->planOrders($customers, $demo, $manager);
        $this->planServices($customers, $demo, $workshop);
        $this->planRestocks($manager);

        // Historic demo orders include gateway-paid ones; real checkout rejects unconfigured gateways,
        // so for back-filling only, treat every method as available.
        app()->singleton(\App\Services\Payment\PaymentManager::class, fn ($app) => new class($app->make(\App\Services\OrderService::class)) extends \App\Services\Payment\PaymentManager {
            public function isAvailable(\App\Enums\PaymentMethod|string $method): bool
            {
                return true;
            }
        });

        // ---- run the timeline in chronological order ----
        usort($this->events, fn ($a, $b) => [$a[0]->timestamp, $a[1]] <=> [$b[0]->timestamp, $b[1]]);
        foreach ($this->events as [$at, , $fn]) {
            Carbon::setTestNow($at);
            try {
                $fn();
            } catch (Throwable $e) {
                $this->failures++;
                $this->command?->warn('event failed: '.$e->getMessage());
            }
        }

        // ---- other activity ----
        $this->testRides($customers, $demo);
        $this->bikeBookings($customers, $demo, $manager);
        $this->bikeReviews($customers, $demo);
        $this->wishlists($customers, $demo);
        $this->miscNotifications($demo, $customers);
        $this->contactMessages();
        $this->auditLogs($admin, $manager);

        Carbon::setTestNow();
        $this->tidyNotifications();
        $this->demoCart($demo);
        $this->command?->info("Demo activity seeded ({$this->failures} event failures).");
    }

    private function ev(Carbon $at, callable $fn): void
    {
        $at = $at->copy();
        if ($at->gt($this->real)) {
            $at = $this->real->copy()->subMinutes(2);
        }
        $this->events[] = [$at, $this->seq++, $fn];
    }

    private function backdateCatalog(Carbon $start, $users): void
    {
        DB::table('inventory_transactions')->where('reference', 'OPENING')->update(['created_at' => $start->copy()->subDay(), 'updated_at' => $start->copy()->subDay()]);
        foreach (['bikes', 'products'] as $t) {
            foreach (DB::table($t)->pluck('id') as $id) {
                $d = $start->copy()->subDays(mt_rand(2, 90));
                DB::table($t)->where('id', $id)->update(['created_at' => $d, 'updated_at' => $d]);
            }
        }
        foreach ($users as $u) {
            DB::table('users')->where('id', $u->id)->update(['created_at' => $start->copy()->subDays(mt_rand(1, 30))]);
        }
    }

    // ------------------------------------------------------------------ ORDERS

    private function planOrders($customers, User $demo, User $manager): void
    {
        $old = array_merge(array_fill(0, 20, 'delivered'), array_fill(0, 4, 'cancelled'), array_fill(0, 2, 'refunded'));
        shuffle($old);
        $plan = [];
        foreach ($old as $i => $status) {
            $plan[] = [$status, (int) round(178 - $i * (162 / 25))];
        }
        foreach ([['refunded', 13], ['cancelled', 11], ['shipped', 8], ['shipped', 6], ['shipped', 5], ['processing', 4], ['processing', 3], ['processing', 3],
            ['confirmed', 2], ['confirmed', 2], ['confirmed', 1], ['pending', 1], ['pending', 0], ['pending', 0]] as $p) {
            $plan[] = $p;
        }

        $gateways = [PaymentMethod::Sslcommerz, PaymentMethod::Bkash, PaymentMethod::Nagad];
        $partialDone = false;
        $welcomeUsed = [];
        $rideUsed = [];
        $g = 0;

        foreach ($plan as $i => [$status, $days]) {
            $user = $i % 5 === 2 ? $demo : $customers[($i * 7 + 3) % $customers->count()];
            $t0 = $this->real->copy()->subDays($days)->setTime(mt_rand(10, 20), mt_rand(0, 59));
            if ($days === 0) {
                $t0 = $this->real->copy()->subMinutes(mt_rand(25, 180));
            }
            $gateway = ($i % 6 === 1 || $status === 'refunded') ? $gateways[$g++ % 3] : null;
            $partial = ! $partialDone && $status === 'delivered' && $days < 100 && $days > 40;
            if ($partial) {
                $partialDone = true;
                $gateway = $gateways[0];
            }
            $method = $gateway ?? PaymentMethod::Cod;

            // coupons: WELCOME10 on a user's first order, RIDE500 on a later one (validated at placement)
            $coupon = null;
            if (! isset($welcomeUsed[$user->id])) {
                $coupon = 'WELCOME10';
                $welcomeUsed[$user->id] = true;
            } elseif (! isset($rideUsed[$user->id]) && $i % 3 === 0) {
                $coupon = 'RIDE500';
                $rideUsed[$user->id] = true;
            }

            $ctx = new \stdClass;
            $ctx->user = $user;
            $this->ev($t0, function () use ($ctx, $method, $coupon, $manager) {
                Auth::setUser($manager);
                $ctx->order = $this->placeOrder($ctx->user, $method, $coupon);
            });

            $paid = $gateway && ! in_array($status, ['pending', 'cancelled'], true);
            if ($gateway) {
                $this->ev($t0->copy()->addMinutes(1), function () use ($ctx) {
                    $pay = $ctx->order->payments()->latest('id')->first();
                    $pay->update(['tran_id' => 'APX'.$ctx->order->id.'-'.strtoupper(substr(md5('tran'.$ctx->order->id), 0, 10))]);
                });
            }
            if ($paid) {
                $this->ev($t0->copy()->addMinutes(4), function () use ($ctx, $method) {
                    $pay = $ctx->order->payments()->latest('id')->first();
                    $val = 'VAL'.$pay->id.'0'.$ctx->order->id;
                    app(PaymentManager::class)->markPaid(new VerificationResult(true, $pay, [
                        'status' => 'VALID', 'tran_id' => $pay->tran_id, 'val_id' => $val,
                        'amount' => (string) $pay->amount, 'currency' => 'BDT',
                        'card_type' => match ($method) { PaymentMethod::Bkash => 'BKASH-BKash', PaymentMethod::Nagad => 'NAGAD-Nagad', default => 'VISA-Dutch Bangla' },
                        'sandbox' => true,
                    ], null, $val));
                });
            }

            $setStatus = function (Carbon $at, OrderStatus $to, ?string $note = null) use ($ctx, $manager) {
                $this->ev($at, function () use ($ctx, $to, $note, $manager) {
                    Auth::setUser($manager);
                    $o = $ctx->order->fresh();
                    if ($to === OrderStatus::Shipped) {
                        $o->update(['tracking_no' => 'PTH'.mt_rand(10000000, 99999999)]);
                    }
                    app(OrderService::class)->updateStatus($o, $to, $note, $manager->id);
                });
            };

            if ($status === 'cancelled') {
                $t = $t0->copy()->addHours(mt_rand(3, 18));
                if ($i % 2 === 0 || $method !== PaymentMethod::Cod) {
                    $this->ev($t, fn () => app(OrderService::class)->cancelByCustomer($ctx->order->fresh(), $ctx->user, 'Ordered by mistake, will reorder.'));
                } else {
                    $setStatus($t->copy()->subHours(2), OrderStatus::Confirmed, 'Confirmed by phone');
                    $setStatus($t->copy()->addHour(), OrderStatus::Cancelled, 'Customer not reachable on call');
                }

                continue;
            }

            $t = $t0->copy();
            if (! $paid && $status !== 'pending') {
                $t = $t0->copy()->addHours(mt_rand(1, 6));
                $setStatus($t, OrderStatus::Confirmed, 'Order confirmed by phone');
            }
            if (in_array($status, ['processing', 'shipped', 'delivered', 'refunded'], true)) {
                $t = $t0->copy()->addHours(mt_rand(7, 28));
                $setStatus($t, OrderStatus::Processing, 'Items picked and packed');
            }
            if (in_array($status, ['shipped', 'delivered', 'refunded'], true)) {
                $t = $t->copy()->addHours(mt_rand(10, 30));
                $setStatus($t, OrderStatus::Shipped, 'Handed over to courier');
            }
            if (in_array($status, ['delivered', 'refunded'], true)) {
                $t = $t->copy()->addHours(mt_rand(20, 70));
                $setStatus($t, OrderStatus::Delivered, 'Delivered to customer');
                if ($status === 'refunded') {
                    $this->ev($t->copy()->addDays(mt_rand(2, 4)), function () use ($ctx, $manager) {
                        Auth::setUser($manager);
                        $o = $ctx->order->fresh();
                        app(OrderService::class)->refund($o, (float) $o->total, 'Item not as described; returned in original packaging.', $manager->id);
                    });
                } elseif ($partial) {
                    $this->ev($t->copy()->addDays(3), function () use ($ctx, $manager) {
                        Auth::setUser($manager);
                        $o = $ctx->order->fresh();
                        app(OrderService::class)->refund($o, round((float) $o->total * 0.3, 2), 'One item returned (wrong fitment).', $manager->id);
                    });
                } else {
                    $this->ev($t->copy()->addDays(mt_rand(2, 6)), fn () => $this->reviewFromOrder($ctx->order->fresh(), $i));
                }
            }
        }
    }

    private function placeOrder(User $user, PaymentMethod $method, ?string $couponCode): Order
    {
        $cands = Product::query()->where('is_active', true)->whereColumn('stock', '>', 'low_stock_threshold')->where('stock', '>=', 5)
            ->whereNotIn('sku', self::PROTECTED_SKUS)->get();
        $picked = $cands->shuffle()->take(min($cands->count(), mt_rand(1, 4)));
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);
        $cart->items()->delete();
        $subtotal = 0.0;
        foreach ($picked as $p) {
            $qty = max(1, min(mt_rand(1, $p->final_price > 6000 ? 1 : 3), $p->stock - $p->low_stock_threshold));
            $cart->items()->create(['product_id' => $p->id, 'quantity' => $qty, 'unit_price' => $p->final_price]);
            $subtotal += $p->final_price * $qty;
        }
        if ($couponCode) {
            try {
                app(CouponService::class)->validate($couponCode, $subtotal, $user);
            } catch (Throwable) {
                $couponCode = null;
            }
        }
        $addr = Address::where('user_id', $user->id)->orderByDesc('is_default')->first();
        if ($user->email === 'customer@apex.test' && mt_rand(0, 3) === 0) {
            $addr = Address::where('user_id', $user->id)->where('label', 'Office')->first() ?? $addr;
        }
        $notes = [null, null, null, 'Please call before delivery.', 'Leave with the security guard if I am out.', 'Need it before the weekend ride, thanks!'][mt_rand(0, 5)];

        return app(CheckoutService::class)->placeOrder($user, [
            'name' => $addr->name, 'email' => $user->email, 'phone' => $addr->phone, 'address_line' => $addr->address_line,
            'city' => $addr->city, 'district' => $addr->district, 'postcode' => $addr->postcode,
            'payment_method' => $method->value, 'notes' => $notes,
        ], $couponCode);
    }

    private function reviewFromOrder(Order $order, int $i): void
    {
        if ($i % 2 === 1 || ! $order->user_id) {
            return;
        }
        $item = $order->items()->whereNotNull('product_id')->inRandomOrder()->first();
        if (! $item || Review::where('user_id', $order->user_id)->where('reviewable_type', 'product')->where('reviewable_id', $item->product_id)->exists()) {
            return;
        }
        $rating = [5, 5, 5, 4, 4, 4, 3, 2][mt_rand(0, 7)];
        [$title, $body] = $this->reviewText('part', $rating);
        $recent = now()->gt($this->real->copy()->subDays(14));
        Review::create([
            'user_id' => $order->user_id, 'reviewable_type' => 'product', 'reviewable_id' => $item->product_id,
            'rating' => $rating, 'title' => $title, 'body' => $body, 'is_approved' => ! ($recent || $rating <= 2),
        ]);
    }

    private function reviewText(string $kind, int $rating): array
    {
        $parts = [
            5 => [['Exactly what I needed', 'Genuine part, perfect fitment and it arrived within two days. Packaging was solid. Will order again.'], ['Great quality', 'Build quality is excellent and noticeably better than the local alternative I used before.'], ['Highly recommended', 'Good price compared to other shops and the staff confirmed compatibility with my bike before shipping.']],
            4 => [['Good value', 'Works well and fits properly. Delivery took a day longer than expected but otherwise no complaints.'], ['Solid product', 'Does the job. The packaging could be better, but the part itself is fine.']],
            3 => [['Okay for the price', 'It works but the finish is average. Fitment needed a little adjustment at the workshop.']],
            2 => [['Not as expected', 'Fitment was slightly off for my model and the colour differs from the photo. Support was helpful though.']],
        ];
        $bike = [
            5 => [['Dream machine', 'Smooth engine, comfortable ergonomics and the showroom team made the whole purchase effortless. Highly recommended.'], ['Worth every taka', 'Excellent handling and finish. The test ride at Apex convinced me within minutes.']],
            4 => [['Very good bike', 'Great performance and looks. Only wish the seat were a little softer on long rides.']],
            3 => [['Decent but not perfect', 'Good for city riding. Vibration at high revs is noticeable; service support at Apex is great though.']],
            2 => [['Mixed feelings', 'Looks fantastic but fuel economy is lower than advertised in heavy Dhaka traffic.']],
        ];
        $pool = ($kind === 'bike' ? $bike : $parts)[$rating];

        return $pool[mt_rand(0, count($pool) - 1)];
    }

    private function planRestocks(User $manager): void
    {
        foreach ([150, 110, 70, 35] as $n => $days) {
            $this->ev($this->real->copy()->subDays($days)->setTime(11, 0), function () use ($manager, $n) {
                $inv = app(InventoryService::class);
                $products = Product::query()->where('is_active', true)->whereNotIn('sku', self::PROTECTED_SKUS)
                    ->whereColumn('stock', '<=', DB::raw('low_stock_threshold * 3'))->orderBy('stock')->limit(10)->get();
                foreach ($products as $p) {
                    $inv->increase($p, 20, InventoryType::Purchase, 'PO-2026-'.str_pad((string) ($n + 11), 3, '0', STR_PAD_LEFT), 'Supplier restock', $manager->id);
                }
            });
        }
    }

    // ---------------------------------------------------------------- SERVICES

    private function planServices($customers, User $demo, User $workshop): void
    {
        $slots = ['09:00 - 11:00', '11:00 - 13:00', '14:00 - 16:00', '16:00 - 18:00'];
        $services = Service::where('is_active', true)->orderBy('id')->get();
        $mechanics = Mechanic::where('is_active', true)->orderBy('id')->get();
        $plans = [];
        for ($i = 0; $i < 14; $i++) {
            $plans[] = ['delivered', (int) round(170 - $i * 11), 0];
        }
        foreach ([[8, 'completed'], [7, 'completed'], [5, 'completed'], [4, 'quality_check'], [4, 'in_progress'], [3, 'in_progress'], [3, 'in_progress']] as [$d, $s]) {
            $plans[] = [$s, $d, 0];
        }
        foreach ([1, 1, 2, 2] as $d) {
            $plans[] = ['confirmed', $d, 1];
        }
        foreach ([0, 0, 1, 1] as $d) {
            $plans[] = ['pending', $d, 1];
        }
        $plans[] = ['cancelled', 40, 0];
        $plans[] = ['cancelled', 15, 0];
        $plans[] = ['rejected', 60, 0];
        $plans[] = ['rejected', 25, 0];

        foreach ($plans as $i => [$final, $days, $future]) {
            $user = $i % 4 === 1 ? $demo : $customers[($i * 5 + 1) % $customers->count()];
            $bike = CustomerBike::where('user_id', $user->id)->inRandomOrder()->first();
            $service = $services[($i * 3) % $services->count()];
            $tc = $this->real->copy()->subDays($days)->setTime(mt_rand(9, 20), mt_rand(0, 59));
            if ($days === 0) {
                $tc = $this->real->copy()->subMinutes(mt_rand(30, 240));
            }
            if ($future) {
                $date = $this->openDay($this->real->copy()->addDays(mt_rand(2, 8)));
            } elseif (in_array($final, ['in_progress', 'quality_check', 'completed'], true)) {
                $date = $this->openDay($tc->copy()->addDay());
                if ($date->gt($this->real->copy()->subDay())) {
                    $date = $this->openDay($this->real->copy()->subDays(2), -1);
                }
            } else {
                $date = $this->openDay($tc->copy()->addDays(mt_rand(2, 4)));
            }
            if (! $future && $date->lte($tc->copy()->startOfDay())) {
                $date = $this->openDay($tc->copy()->addDays(2));
            }
            $slot = $slots[$i % 4];
            $ctx = new \stdClass;

            $this->ev($tc, function () use ($ctx, $user, $service, $bike, $date, $slot, $workshop, $i) {
                Auth::setUser($workshop);
                $ctx->booking = app(ServiceBookingService::class)->create($user, [
                    'service_id' => $service->id, 'scheduled_date' => $date->toDateString(), 'time_slot' => $slot,
                    'customer_bike_id' => $bike?->id, 'include_parts' => $i % 3 === 0,
                    'notes' => [null, 'Engine makes a ticking noise at idle.', 'Please check the chain and brakes too.', 'Routine service before a long trip.', null][$i % 5],
                ]);
            });

            $doConfirm = function (Carbon $at) use ($ctx, $mechanics, $workshop, $i) {
                $this->ev($at, function () use ($ctx, $mechanics, $workshop, $i) {
                    Auth::setUser($workshop);
                    $svc = app(ServiceBookingService::class);
                    $b = $ctx->booking->fresh();
                    for ($k = 0; $k < $mechanics->count(); $k++) {
                        try {
                            $ctx->booking = $svc->confirm($b, $mechanics[($i + $k) % $mechanics->count()]->id);

                            return;
                        } catch (ValidationException) {
                            $b = $ctx->booking->fresh();
                        }
                    }
                    $ctx->booking = $svc->confirm($b);
                });
            };
            $progress = function (Carbon $at, ServiceStatus $to, ?string $note, bool $cost = false) use ($ctx, $workshop, $i) {
                $this->ev($at, function () use ($ctx, $to, $note, $cost, $workshop, $i) {
                    Auth::setUser($workshop);
                    $b = $ctx->booking->fresh();
                    $final = $cost ? (float) $b->estimated_cost + [0, 350, 800, 1250][$i % 4] : null;
                    $ctx->booking = app(ServiceBookingService::class)->updateProgress($b, $to, $note, $final);
                });
            };
            $d9 = $date->copy()->setTime(9, 30);

            switch ($final) {
                case 'pending':
                    break;
                case 'confirmed':
                    $doConfirm($tc->copy()->addHours(2));
                    break;
                case 'cancelled':
                    if ($i % 2 === 0) {
                        $doConfirm($tc->copy()->addHours(3));
                    }
                    $this->ev($tc->copy()->addHours(20), fn () => app(ServiceBookingService::class)->cancel($ctx->booking->fresh(), 'Change of plans, will rebook next month.', $user));
                    break;
                case 'rejected':
                    $this->ev($tc->copy()->addHours(3), function () use ($ctx, $workshop) {
                        Auth::setUser($workshop);
                        app(ServiceBookingService::class)->reject($ctx->booking->fresh(), 'That slot is fully reserved for warranty jobs. Please rebook another day.');
                    });
                    break;
                default:
                    $doConfirm($tc->copy()->addHours(2));
                    $progress($d9, ServiceStatus::InProgress, 'Bike received and inspection started.');
                    if (in_array($final, ['quality_check', 'completed', 'delivered'], true)) {
                        $progress($d9->copy()->addHours(2), ServiceStatus::QualityCheck, 'Work finished, running final checks and a test ride.');
                    }
                    if (in_array($final, ['completed', 'delivered'], true)) {
                        $progress($d9->copy()->addHours(3), ServiceStatus::Completed, 'Service completed. Ready for pickup.', true);
                    }
                    if ($final === 'delivered') {
                        $progress($d9->copy()->addHours(5), ServiceStatus::Delivered, 'Handed over to the customer.');
                    }
            }
        }
    }

    /** First non-closed (non-Friday) day on/after $from (dir +1) or on/before it (dir -1). */
    private function openDay(Carbon $from, int $dir = 1): Carbon
    {
        $d = $from->copy()->startOfDay();
        while ($d->dayOfWeek === Carbon::FRIDAY) {
            $d->addDays($dir);
        }

        return $d;
    }

    // ------------------------------------------------------- OTHER ACTIVITY

    private function testRides($customers, User $demo): void
    {
        $bikes = Bike::active()->where('condition', 'new')->orderBy('id')->get();
        $slots = ['10:00 AM - 12:00 PM', '12:00 PM - 02:00 PM', '02:00 PM - 04:00 PM', '04:00 PM - 06:00 PM'];
        $rows = [
            ['pending', 3], ['pending', 5], ['pending', 2], ['confirmed', 1], ['confirmed', 4], ['confirmed', 6],
            ['completed', -12], ['completed', -33], ['completed', -60], ['completed', -95], ['rejected', -20], ['cancelled', -8],
        ];
        foreach ($rows as $i => [$status, $off]) {
            $user = $i === 11 ? null : ($i % 3 === 0 ? $demo : $customers[($i * 3) % $customers->count()]);
            $created = $this->real->copy()->addDays($off - ($off > 0 ? 3 : 4))->setTime(mt_rand(10, 21), mt_rand(0, 59));
            Carbon::setTestNow($created->gt($this->real) ? $this->real : $created);
            TestRideBooking::create([
                'user_id' => $user?->id, 'bike_id' => $bikes[($i * 5) % $bikes->count()]->id,
                'name' => $user?->name ?? 'Rashed Karim (walk-in)', 'phone' => $user?->phone ?? '01755500199',
                'preferred_date' => $this->openDay($this->real->copy()->addDays($off))->toDateString(), 'time_slot' => $slots[$i % 4],
                'status' => $status, 'notes' => $status === 'rejected' ? 'Rider licence not valid for this engine size.' : ($i % 2 ? 'First time on a sport bike.' : null),
            ]);
        }
        Carbon::setTestNow();
    }

    private function bikeBookings($customers, User $demo, User $manager): void
    {
        $inv = app(InventoryService::class);
        $rows = [['pending', 25, 0], ['pending', 7, 0], ['confirmed', 12, 25000], ['confirmed', 5, 50000], ['completed', 90, 1], ['completed', 48, 1], ['cancelled', 30, 0], ['rejected', 18, 0]];
        $bikes = Bike::active()->where('condition', 'new')->where('stock', '>=', 2)->orderBy('price')->get();
        foreach ($rows as $i => [$status, $days, $paid]) {
            $bike = $bikes[($i * 3) % $bikes->count()];
            $user = $i === 2 ? $demo : $customers[($i * 2) % $customers->count()];
            Carbon::setTestNow($this->real->copy()->subDays($days)->setTime(12, 20));
            $amount = $paid === 1 ? (float) $bike->final_price : (float) $paid;
            $booking = BikeBooking::create([
                'booking_no' => BikeBooking::generateBookingNo(), 'user_id' => $user->id, 'bike_id' => $bike->id,
                'color' => $bike->colors[0] ?? null, 'amount_paid' => $amount, 'status' => $status,
                'notes' => $status === 'rejected' ? 'Colour unavailable; customer notified.' : null,
            ]);
            if ($status === 'completed') {
                Carbon::setTestNow($this->real->copy()->subDays($days - 6));
                $inv->decrease($bike, 1, InventoryType::Sale, $booking->booking_no, 'Showroom sale', $manager->id);
                NotificationService::user($user, 'booking', "Bike {$booking->booking_no} handed over", "Congratulations on your new {$bike->name}!", null, [], false);
            } elseif ($status === 'confirmed') {
                NotificationService::user($user, 'booking', "Bike booking {$booking->booking_no} confirmed", "{$bike->name} is reserved for you.", null, [], false);
            }
        }
        Carbon::setTestNow();
    }

    private function bikeReviews($customers, User $demo): void
    {
        $bikes = Bike::active()->orderBy('id')->take(10)->get();
        foreach ($bikes as $i => $bike) {
            $user = $i === 0 ? $demo : $customers[($i * 2 + 1) % $customers->count()];
            $rating = [5, 5, 4, 4, 5, 3, 4, 5, 2, 4][$i];
            [$title, $body] = $this->reviewText('bike', $rating);
            Carbon::setTestNow($this->real->copy()->subDays(150 - $i * 14));
            Review::create([
                'user_id' => $user->id, 'reviewable_type' => 'bike', 'reviewable_id' => $bike->id, 'rating' => $rating,
                'title' => $title, 'body' => $body, 'is_approved' => $i < 8,
            ]);
        }
        Carbon::setTestNow();
        $r = Review::where('reviewable_type', 'bike')->where('is_approved', true)->orderBy('id')->first();
        $r?->forceFill(['admin_reply' => 'Thank you for riding with us! See you at your first free service.', 'admin_replied_at' => now()->subDays(100)])->save();
    }

    private function wishlists($customers, User $demo): void
    {
        $bikes = Bike::active()->orderBy('id')->pluck('id');
        $products = Product::where('is_active', true)->where('is_featured', true)->orderBy('id')->pluck('id');
        foreach (collect([$demo])->concat($customers)->take(11) as $i => $u) {
            foreach ([0, 1, 2] as $k) {
                Wishlist::firstOrCreate(['user_id' => $u->id, 'wishable_type' => 'bike', 'wishable_id' => $bikes[($i * 4 + $k * 7) % $bikes->count()]]);
            }
            foreach ([0, 1] as $k) {
                Wishlist::firstOrCreate(['user_id' => $u->id, 'wishable_type' => 'product', 'wishable_id' => $products[($i * 3 + $k * 5) % $products->count()]]);
            }
        }
    }

    private function miscNotifications(User $demo, $customers): void
    {
        $this->at(45, fn () => NotificationService::user($demo, 'promo', 'Festival offer: free delivery on parts', 'Use code RIDE500 on orders above ৳5,000 this month.', '/parts', [], false));
        $this->at(20, fn () => NotificationService::user($demo, 'promo', 'New arrival: Yamaha R15 V4', 'Now in the showroom. Book a test ride today.', '/bikes', [], false));
        $this->at(6, fn () => NotificationService::user($demo, 'system', 'Your garage is ready', 'Add your bikes to track service history and book appointments faster.', '/garage', [], false));
        foreach ($customers->take(5) as $u) {
            $this->at(30, fn () => NotificationService::user($u, 'promo', 'Welcome to Apex Motors', 'Use WELCOME10 for 10% off your first parts order.', '/parts', [], false));
        }
    }

    private function at(int $daysAgo, callable $fn): void
    {
        Carbon::setTestNow($this->real->copy()->subDays($daysAgo)->setTime(10, 0));
        $fn();
        Carbon::setTestNow();
    }

    private function contactMessages(): void
    {
        $rows = [
            ['Rashed Karim', 'rashed.karim@example.test', '01755500199', 'EMI options for Ninja 400', 'Hello, what is the minimum down payment for a Ninja 400 and which banks do you work with?', 12],
            ['Farhana Yesmin', 'farhana.y@example.test', null, 'Spare part availability', 'Do you stock the rear brake disc for the Kawasaki Ninja 400? The page shows only 3 units.', 9],
            ['Mizanur Rahman', 'mizan.r@example.test', '01855500144', 'Service pickup in Mirpur', 'Do you offer pickup and drop for service bookings inside Mirpur?', 4],
            ['Anika Tabassum', 'anika.t@example.test', null, 'Showroom hours', 'Are you open on Saturday evenings? I would like to visit with my family.', 1],
        ];
        foreach ($rows as [$n, $e, $p, $s, $m, $d]) {
            Carbon::setTestNow($this->real->copy()->subDays($d));
            ContactMessage::create(['name' => $n, 'email' => $e, 'phone' => $p, 'subject' => $s, 'message' => $m, 'read_at' => $d > 5 ? $this->real->copy()->subDays($d - 1) : null]);
        }
        Carbon::setTestNow();
    }

    private function auditLogs(User $admin, User $manager): void
    {
        $bike = Bike::orderBy('id')->first();
        $coupon = Coupon::where('code', 'WELCOME10')->first();
        $product = Product::where('sku', 'APX-OL-005')->first();
        $rows = [
            [160, $admin, 'settings_updated', null, ['group' => 'commerce', 'free_delivery_threshold' => ['old' => '0', 'new' => '5000']]],
            [150, $admin, 'coupon_created', $coupon, ['code' => 'WELCOME10']],
            [120, $manager, 'price_updated', $bike, ['price' => ['old' => 645000, 'new' => (float) $bike->price]]],
            [75, $manager, 'stock_adjusted', $product, ['note' => 'Cycle count correction after stock take']],
            [40, $admin, 'staff_login', null, ['email' => $admin->email]],
            [22, $manager, 'banner_updated', null, ['title' => 'Book your service online']],
            [10, $admin, 'settings_updated', null, ['group' => 'service', 'service_slot_capacity' => ['old' => '2', 'new' => '3']]],
        ];
        foreach ($rows as [$d, $user, $action, $subject, $changes]) {
            Carbon::setTestNow($this->real->copy()->subDays($d));
            AuditLogger::log($action, $subject, $changes, $user->id);
        }
        Carbon::setTestNow();
    }

    /** Older notifications are read; the latest ~10 days stay unread for a realistic bell badge. */
    private function tidyNotifications(): void
    {
        Notification::query()->whereNull('read_at')->where('created_at', '<', $this->real->copy()->subDays(10))->get()
            ->each(fn ($n) => $n->forceFill(['read_at' => $n->created_at->copy()->addHours(3)])->save());
    }

    private function demoCart(User $demo): void
    {
        $cart = Cart::firstOrCreate(['user_id' => $demo->id]);
        $cart->items()->delete();
        foreach (Product::where('is_active', true)->whereIn('sku', ['APX-HM-001', 'APX-OL-001'])->get() as $p) {
            $cart->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => $p->final_price]);
        }
    }
}
