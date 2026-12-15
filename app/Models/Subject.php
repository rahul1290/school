<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'status',
    ];

    public function classes()
    {
        return $this->belongsToMany(SchoolClass::class, 'class_subjects', 'subject_id', 'school_class_id')
            ->withPivot(['id', 'status', 'sort_order'])
            ->withTimestamps()
            ->orderBy('school_classes.sort_order');
    }

    public function classSubjects()
    {
        return $this->hasMany(ClassSubject::class);
    }

    public function examSubjects()
    {
        return $this->hasMany(ExamSubject::class);
    }

    public function studentMarks()
    {
        return $this->hasMany(StudentMark::class);
    }
}
