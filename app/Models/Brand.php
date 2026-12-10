<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use GeneratesSlug, HasFactory;

    protected $fillable = ['name', 'slug', 'logo', 'country', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function bikes(): HasMany
    {
        return $this->hasMany(Bike::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function getLogoUrlAttribute(): string
    {
        return asset_url($this->logo, 'brand');
    }
}
