<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_session_id',
        'school_class_id',
        'exam_type_id',
        'name',
        'start_date',
        'end_date',
        'description',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function examType()
    {
        return $this->belongsTo(ExamType::class);
    }

    public function examSubjects()
    {
        return $this->hasMany(ExamSubject::class)->orderBy('exam_date')->orderBy('id');
    }

    /**
     * Return exam subjects sorted by the class's configured subject sort_order,
     * falling back to subject name and exam_subject id.
     */
    public function orderedExamSubjects()
    {
        $orderMap = ClassSubject::where('school_class_id', $this->school_class_id)
            ->pluck('sort_order', 'subject_id');

        return $this->examSubjects()
            ->with('subject')
            ->get()
            ->sortBy(function (ExamSubject $es) use ($orderMap) {
                $order = $orderMap->has($es->subject_id) ? (int) $orderMap->get($es->subject_id) : 999999;
                $name = strtolower((string) ($es->subject ? $es->subject->name : ''));
                return sprintf('%06d_%s_%06d', $order, $name, $es->id);
            })
            ->values();
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'exam_subjects', 'exam_id', 'subject_id')
            ->withPivot(['id', 'exam_date', 'max_marks', 'pass_marks', 'is_grading_enabled'])
            ->withTimestamps();
    }

    public function marks()
    {
        return $this->hasMany(StudentMark::class);
    }
}
