<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradingRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'grade',
        'min_percentage',
        'max_percentage',
        'grade_point',
        'description',
        'is_passing',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'min_percentage' => 'float',
        'max_percentage' => 'float',
        'grade_point' => 'float',
        'is_passing' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Resolve the matching active grade rule for a percentage score.
     */
    public static function resolveForPercentage(float $percentage): ?self
    {
        $rounded = round($percentage, 2);

        return static::where('is_active', true)
            ->where('min_percentage', '<=', $rounded)
            ->where('max_percentage', '>=', $rounded)
            ->orderByDesc('min_percentage')
            ->first();
    }
}
