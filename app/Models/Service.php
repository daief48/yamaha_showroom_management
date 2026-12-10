<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use GeneratesSlug, HasFactory;

    protected $fillable = ['service_category_id', 'name', 'slug', 'category', 'description', 'base_price', 'duration_minutes', 'is_package', 'includes', 'image', 'is_active'];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'includes' => 'array',
            'is_package' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function scopePackages($q)
    {
        return $q->where('is_package', true);
    }

    public function scopeSingles($q)
    {
        return $q->where('is_package', false);
    }

    public function getImageUrlAttribute(): string
    {
        return asset_url($this->image, 'service');
    }
}
