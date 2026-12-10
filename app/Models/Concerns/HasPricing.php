<?php

namespace App\Models\Concerns;

/** For models with `price` and `discount_price`. Accessors: final_price, discount_percent, has_discount, savings. */
trait HasPricing
{
    public function getFinalPriceAttribute(): float
    {
        return (float) ($this->has_discount ? $this->discount_price : $this->price);
    }

    public function getHasDiscountAttribute(): bool
    {
        return $this->discount_price !== null && (float) $this->discount_price > 0 && (float) $this->discount_price < (float) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->has_discount) {
            return 0;
        }

        return (int) round((1 - (float) $this->discount_price / (float) $this->price) * 100);
    }

    public function getSavingsAttribute(): float
    {
        return $this->has_discount ? (float) $this->price - (float) $this->discount_price : 0.0;
    }
}
