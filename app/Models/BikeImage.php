<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BikeImage extends Model
{
    protected $fillable = ['bike_id', 'path', 'alt', 'sort'];

    public function bike(): BelongsTo
    {
        return $this->belongsTo(Bike::class);
    }

    public function getUrlAttribute(): string
    {
        return asset_url($this->path, 'bike');
    }
}
