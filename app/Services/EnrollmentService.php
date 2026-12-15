<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use Illuminate\Support\Facades\Schema;

class EnrollmentService
{
    /**
     * Sync an Admission record into student_enrollments when Approved.
     */
    public function syncAdmission(Admission $admission): ?StudentEnrollment
    {
        if (! $this->tablesExist()) {
            return null;
        }

        $session = $admission->academic_session_id
            ? AcademicSession::find($admission->academic_session_id)
            : AcademicSession::current();

        if (! $session) {
            return null;
        }

        $schoolClass = SchoolClass::where('code', $admission->class)->first();
        if (! $schoolClass) {
            return null;
        }

        $existing = StudentEnrollment::where('admission_id', $admission->id)
            ->where('academic_session_id', $session->id)
            ->first();

        if ($admission->status !== 'Approved') {
            if ($existing && $existing->status === 'Active') {
                $existing->update(['status' => 'Inactive']);
            }
            return $existing;
        }

        $rollNo = $existing && $existing->roll_no
            ? $existing->roll_no
            : ($admission->admission_no ?: null);

        return StudentEnrollment::updateOrCreate(
            [
                'admission_id' => $admission->id,
                'academic_session_id' => $session->id,
            ],
            [
                'school_class_id' => $schoolClass->id,
                'roll_no' => $rollNo,
                'status' => 'Active',
            ]
        );
    }

    /**
     * Enroll all Approved admissions without a record in the given session.
     */
    public function syncAllApprovedForSession(AcademicSession $session): int
    {
        if (! $this->tablesExist()) {
            return 0;
        }

        $classMap = SchoolClass::pluck('id', 'code');
        $enrolledIds = StudentEnrollment::where('academic_session_id', $session->id)
            ->pluck('admission_id')
            ->flip();

        $admissions = Admission::where('status', 'Approved')
            ->where(function ($q) use ($session) {
                $q->whereNull('academic_session_id')
                  ->orWhere('academic_session_id', $session->id);
            })
            ->get();

        $count = 0;
        foreach ($admissions as $admission) {
            if ($enrolledIds->has($admission->id)) {
                continue;
            }
            $classId = $classMap->get($admission->class);
            if (! $classId) {
                continue;
            }

            StudentEnrollment::create([
                'admission_id' => $admission->id,
                'academic_session_id' => $session->id,
                'school_class_id' => $classId,
                'roll_no' => $admission->admission_no ?: null,
                'status' => 'Active',
            ]);
            $count++;
        }

        return $count;
    }

    protected function tablesExist(): bool
    {
        return Schema::hasTable('academic_sessions')
            && Schema::hasTable('school_classes')
            && Schema::hasTable('student_enrollments');
    }
}
