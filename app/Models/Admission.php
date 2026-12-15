<?php

namespace App\Models;

use App\Services\EnrollmentService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted()
    {
        static::saved(function (Admission $admission) {
            app(EnrollmentService::class)->syncAdmission($admission);
        });
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function marks()
    {
        return $this->hasMany(StudentMark::class);
    }
}
