<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'academic_session_id',
        'school_class_id',
        'roll_no',
        'status',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    /**
     * Resolve display roll/admission identifier.
     */
    public function getDisplayIdentifierAttribute(): string
    {
        return $this->roll_no
            ?: ($this->admission && $this->admission->admission_no ? $this->admission->admission_no : ('#' . $this->admission_id));
    }
}
