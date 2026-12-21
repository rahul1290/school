<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicAccordion extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'title',
        'description',
        'bullet_title',
        'bullet_points',
        'image_path',
        'is_calendar_section',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'bullet_points' => 'array',
        'is_calendar_section' => 'boolean',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }
}
