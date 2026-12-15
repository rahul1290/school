<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'allow_multiple',
        'is_default',
        'status',
        'sort_order',
    ];

    protected $casts = [
        'allow_multiple' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function exams()
    {
        return $this->hasMany(Exam::class);
    }
}
