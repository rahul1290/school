<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    use HasFactory;

    protected $table = 'school_classes';

    protected $fillable = [
        'name',
        'code',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'class_subjects', 'school_class_id', 'subject_id')
            ->withPivot(['id', 'status', 'sort_order'])
            ->withTimestamps()
            ->orderBy('class_subjects.sort_order')
            ->orderBy('subjects.name');
    }

    public function classSubjects()
    {
        return $this->hasMany(ClassSubject::class, 'school_class_id');
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'school_class_id');
    }

    public function exams()
    {
        return $this->hasMany(Exam::class, 'school_class_id');
    }
}
