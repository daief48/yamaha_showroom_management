<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['WELCOME10', 'percent', 10, 1000, 500, 500, now()->subMonths(8), now()->addYear(), true],
            ['RIDE500', 'fixed', 500, 5000, null, 200, now()->subMonths(8), now()->addYear(), true],
            ['FESTIVE15', 'percent', 15, 3000, 1500, 100, now()->subMonths(10), now()->subMonths(2), true], // expired sample
        ];
        foreach ($rows as [$code, $type, $value, $min, $max, $limit, $starts, $ends, $active]) {
            $c = Coupon::firstOrNew(['code' => $code]);
            $c->fill([
                'type' => $type, 'value' => $value, 'min_order' => $min, 'max_discount' => $max, 'usage_limit' => $limit,
                'starts_at' => $c->starts_at ?? $starts, 'expires_at' => $c->expires_at ?? $ends, 'is_active' => $active,
            ]);
            $c->save();
        }
    }
}
