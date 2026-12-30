<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryVideo extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'subtitle',
        'video_url',
        'youtube_id',
        'thumbnail_path',
        'duration_label',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'display_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderByDesc('id');
    }

    public function getResolvedThumbnailUrlAttribute(): ?string
    {
        if (! empty($this->thumbnail_path)) {
            return asset($this->thumbnail_path);
        }

        if (! empty($this->youtube_id)) {
            return 'https://img.youtube.com/vi/' . $this->youtube_id . '/hqdefault.jpg';
        }

        return null;
    }

    public function getEmbedUrlAttribute(): ?string
    {
        if (! empty($this->youtube_id)) {
            return 'https://www.youtube.com/embed/' . $this->youtube_id . '?autoplay=1&rel=0';
        }

        return null;
    }
}
