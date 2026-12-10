<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Wishlist extends Model
{
    protected $fillable = ['user_id', 'wishable_type', 'wishable_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Bike or Product. */
    public function wishable(): MorphTo
    {
        return $this->morphTo();
    }
}
