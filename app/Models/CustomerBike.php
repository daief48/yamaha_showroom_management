<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerBike extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'brand', 'model', 'year', 'reg_no', 'color', 'odometer', 'notes', 'image'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function serviceBookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return trim("{$this->brand} {$this->model}".($this->year ? " ({$this->year})" : ''));
    }

    public function getImageUrlAttribute(): string
    {
        return asset_url($this->image, 'bike');
    }
}
