<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleReview extends Model
{
    protected $fillable = ['reviewer_name', 'avatar_url', 'rating', 'body', 'source', 'reviewed_at', 'sort', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'rating' => 'integer',
            'sort' => 'integer',
            'reviewed_at' => 'date',
        ];
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort')->latest('reviewed_at');
    }

    /** First letter of reviewer name for avatar fallback. */
    public function getInitialAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->reviewer_name ?: 'G', 0, 1));
    }
}
