<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FacilityAccordion extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'title',
        'description',
        'bullet_title',
        'bullet_points',
        'image_path',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'bullet_points' => 'array',
        'display_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('id');
    }
}
