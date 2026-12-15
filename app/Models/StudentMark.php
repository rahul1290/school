<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentMark extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_session_id',
        'school_class_id',
        'exam_id',
        'exam_subject_id',
        'subject_id',
        'admission_id',
        'student_enrollment_id',
        'max_marks',
        'obtained_marks',
        'attendance_status',
        'grade',
        'remarks',
        'status',
        'entered_by',
        'published_at',
        'published_by',
    ];

    protected $casts = [
        'max_marks' => 'float',
        'obtained_marks' => 'float',
        'published_at' => 'datetime',
    ];

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function examSubject()
    {
        return $this->belongsTo(ExamSubject::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function enrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function enteredBy()
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function publishedBy()
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
