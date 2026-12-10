<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\ShopException;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;

class CouponService
{
    /** Validate a code for a subtotal (and optional user). Throws ShopException with a displayable message. */
    public function validate(string $code, float $subtotal, ?User $user = null, ?Coupon $locked = null): Coupon
    {
        $coupon = $locked ?? Coupon::query()->where('code', strtoupper(trim($code)))->first();
        if (! $coupon || ! $coupon->is_active) {
            throw new ShopException('This coupon code is invalid.');
        }
        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            throw new ShopException('This coupon is not active yet.');
        }
        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            throw new ShopException('This coupon has expired.');
        }
        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new ShopException('This coupon has reached its usage limit.');
        }
        if ($coupon->min_order !== null && $subtotal < (float) $coupon->min_order) {
            throw new ShopException('Minimum order of '.money($coupon->min_order).' required for this coupon.');
        }
        if ($user && filter_var(setting('coupon_once_per_user', true), FILTER_VALIDATE_BOOLEAN)) {
            $used = Order::query()->where('user_id', $user->id)->where('coupon_id', $coupon->id)
                ->whereNotIn('status', [OrderStatus::Cancelled->value])->exists();
            if ($used) {
                throw new ShopException('You have already used this coupon.');
            }
        }

        return $coupon;
    }

    /** Discount amount (never more than the subtotal). */
    public function discount(Coupon $coupon, float $subtotal): float
    {
        $d = $coupon->type === 'percent'
            ? $subtotal * (float) $coupon->value / 100
            : (float) $coupon->value;
        if ($coupon->max_discount !== null && (float) $coupon->max_discount > 0) {
            $d = min($d, (float) $coupon->max_discount);
        }

        return round(max(0, min($d, $subtotal)), 2);
    }

    /** Call inside the order transaction: re-locks, re-validates and increments used_count. */
    public function consume(Coupon $coupon, float $subtotal, ?User $user = null): float
    {
        $locked = Coupon::query()->lockForUpdate()->findOrFail($coupon->id);
        $this->validate($locked->code, $subtotal, $user, $locked);
        $locked->increment('used_count');

        return $this->discount($locked, $subtotal);
    }
}
