<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BikeCategory extends Model
{
    use GeneratesSlug, HasFactory;

    protected $fillable = ['name', 'slug', 'icon', 'image', 'description', 'sort', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function bikes(): HasMany
    {
        return $this->hasMany(Bike::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort')->orderBy('name');
    }

    public function getImageUrlAttribute(): string
    {
        return asset_url($this->image, 'bike');
    }
}
