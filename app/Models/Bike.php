<?php

namespace App\Models;

use App\Enums\BikeCondition;
use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\HasPricing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bike extends Model
{
    use GeneratesSlug, HasFactory, HasPricing, SoftDeletes;

    protected $fillable = [
        'brand_id', 'bike_category_id', 'name', 'slug', 'model_year', 'condition', 'price', 'discount_price', 'stock', 'sku',
        'engine_cc', 'mileage', 'transmission', 'fuel_type', 'power', 'torque', 'top_speed', 'weight', 'colors', 'description',
        'thumbnail', 'is_featured', 'is_active', 'views', 'used_km', 'owner_count', 'reg_year',
    ];

    protected function casts(): array
    {
        return [
            'condition' => BikeCondition::class,
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'colors' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'stock' => 'integer',
            'views' => 'integer',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BikeCategory::class, 'bike_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(BikeImage::class)->orderBy('sort');
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(BikeSpecification::class)->orderBy('sort');
    }

    /** Compatible spare parts. */
    public function compatibleProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'bike_compatibilities');
    }

    public function testRideBookings(): HasMany
    {
        return $this->hasMany(TestRideBooking::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(BikeBooking::class);
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function approvedReviews(): MorphMany
    {
        return $this->reviews()->where('is_approved', true);
    }

    public function wishlists(): MorphMany
    {
        return $this->morphMany(Wishlist::class, 'wishable');
    }

    public function inventoryTransactions(): MorphMany
    {
        return $this->morphMany(InventoryTransaction::class, 'inventoriable')->latest();
    }

    // scopes
    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function scopeFeatured($q)
    {
        return $q->where('is_featured', true);
    }

    public function scopeInStock($q)
    {
        return $q->where('stock', '>', 0);
    }

    public function scopeNew($q)
    {
        return $q->where('condition', BikeCondition::New->value);
    }

    public function scopeUsed($q)
    {
        return $q->where('condition', BikeCondition::Used->value);
    }

    public function scopeSearch($q, ?string $term)
    {
        return $term ? $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%")
            ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$term}%"))) : $q;
    }

    // accessors
    public function getThumbnailUrlAttribute(): string
    {
        return asset_url($this->thumbnail, 'bike');
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    public function getIsUsedAttribute(): bool
    {
        return $this->condition === BikeCondition::Used;
    }

    public function getAverageRatingAttribute(): float
    {
        return round((float) $this->approvedReviews()->avg('rating'), 1);
    }

    public function getFullNameAttribute(): string
    {
        return trim(($this->brand?->name ?? '').' '.$this->name);
    }
}
