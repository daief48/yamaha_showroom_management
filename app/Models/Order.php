<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_no', 'user_id', 'name', 'email', 'phone', 'address_line', 'city', 'district', 'postcode',
        'subtotal', 'discount', 'delivery_charge', 'total', 'coupon_id', 'coupon_code', 'status', 'payment_status',
        'payment_method', 'delivery_zone', 'tracking_no', 'notes', 'placed_at', 'confirmed_at', 'shipped_at',
        'delivered_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'total' => 'decimal:2',
            'placed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** e.g. APX-20261209-A1B2C3 (unique). */
    public static function generateOrderNo(): string
    {
        do {
            $no = 'APX-'.now()->format('Ymd').'-'.strtoupper(\Illuminate\Support\Str::random(6));
        } while (static::where('order_no', $no)->exists());

        return $no;
    }

    public function getRouteKeyName(): string
    {
        return 'order_no';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function getFullAddressAttribute(): string
    {
        return collect([$this->address_line, $this->city, $this->district, $this->postcode])->filter()->implode(', ');
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function getCanCancelAttribute(): bool
    {
        return in_array($this->status, [OrderStatus::Pending, OrderStatus::Confirmed], true);
    }

    public function scopeStatus($q, OrderStatus|string $status)
    {
        return $q->where('status', $status instanceof OrderStatus ? $status->value : $status);
    }
}
