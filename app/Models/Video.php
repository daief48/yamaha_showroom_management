<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Video extends Model
{
    protected $fillable = ['title', 'description', 'youtube_url', 'thumbnail', 'sort', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    /** Extract the YouTube video id from any common URL shape (watch, youtu.be, embed, shorts). */
    public function getYoutubeIdAttribute(): ?string
    {
        $url = trim((string) $this->youtube_url);
        if ($url === '') {
            return null;
        }

        // Already a bare 11-char id?
        if (preg_match('#^[A-Za-z0-9_-]{11}$#', $url)) {
            return $url;
        }

        if (preg_match('#(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    /** Privacy-enhanced embed URL for the iframe, or null when the link can't be parsed. */
    public function getEmbedUrlAttribute(): ?string
    {
        return $this->youtube_id
            ? 'https://www.youtube-nocookie.com/embed/'.$this->youtube_id.'?autoplay=1&rel=0'
            : null;
    }

    /** Admin-uploaded thumbnail if present, else YouTube's own, else the placeholder. */
    public function getThumbnailUrlAttribute(): string
    {
        if (filled($this->thumbnail)) {
            return asset_url($this->thumbnail, 'hero');
        }

        return $this->youtube_id
            ? 'https://img.youtube.com/vi/'.$this->youtube_id.'/hqdefault.jpg'
            : asset_url(null, 'hero');
    }
}
