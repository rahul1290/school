<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vacancy extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'department',
        'employment_type',
        'qualification',
        'experience',
        'positions_count',
        'last_date',
        'description',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'positions_count' => 'integer',
        'last_date' => 'date',
        'display_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function applications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderByDesc('id');
    }
}
