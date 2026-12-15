<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSubject extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id',
        'subject_id',
        'exam_date',
        'max_marks',
        'pass_marks',
        'is_grading_enabled',
    ];

    protected $casts = [
        'exam_date' => 'date',
        'max_marks' => 'float',
        'pass_marks' => 'float',
        'is_grading_enabled' => 'boolean',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function marks()
    {
        return $this->hasMany(StudentMark::class);
    }
}
