<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Review extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'reviewable_type', 'reviewable_id', 'rating', 'title', 'body', 'is_approved'];

    protected function casts(): array
    {
        return ['is_approved' => 'boolean', 'rating' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Bike or Product. */
    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeApproved($q)
    {
        return $q->where('is_approved', true);
    }
}
