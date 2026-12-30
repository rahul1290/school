<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\Exam;
use App\Models\ParentAccount;
use App\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

class ParentPortalService
{
    /** @var ResultService */
    protected $resultService;

    public function __construct(ResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    /**
     * Normalize any phone input (+91, spaces, hyphens, leading 0) to 10-digit tail for reliable matching.
     */
    public function normalizeMobile(?string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', (string) $mobile);
        if (strlen($digits) > 10) {
            return substr($digits, -10);
        }

        return $digits;
    }

    /**
     * Find all Approved students linked to the given normalized parent mobile number.
     */
    public function findLinkedStudents(string $mobile): Collection
    {
        $normalized = $this->normalizeMobile($mobile);
        if (strlen($normalized) < 8) {
            return collect();
        }

        return Admission::with([
            'academicSession',
            'enrollments.schoolClass',
            'enrollments.academicSession',
        ])
            ->where('status', 'Approved')
            ->where(function ($q) use ($normalized) {
                $q->whereRaw("RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(father_mobile, ''), ' ', ''), '-', ''), '+', ''), '(', ''), 10) = ?", [$normalized])
                  ->orWhereRaw("RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(mother_mobile, ''), ' ', ''), '-', ''), '+', ''), '(', ''), 10) = ?", [$normalized]);
            })
            ->orderBy('name')
            ->get()
            ->filter(function (Admission $admission) use ($normalized) {
                return $this->normalizeMobile($admission->father_mobile) === $normalized
                    || $this->normalizeMobile($admission->mother_mobile) === $normalized;
            })
            ->values();
    }

    /**
     * Verify whether a student matches the given verification factor (DOB or Admission No).
     */
    public function matchesVerification(Collection $students, string $type, string $value): ?Admission
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if ($type === 'admission_no') {
            $needle = strtolower($trimmed);
            return $students->first(function (Admission $student) use ($needle) {
                return ! empty($student->admission_no)
                    && strtolower(trim((string) $student->admission_no)) === $needle;
            });
        }

        // Date of birth check supporting YYYY-MM-DD, DD-MM-YYYY, DD/MM/YYYY
        $parsedInputDate = $this->parseFlexibleDate($trimmed);
        if (! $parsedInputDate) {
            return null;
        }

        return $students->first(function (Admission $student) use ($parsedInputDate) {
            if (empty($student->dob)) {
                return false;
            }
            try {
                return Carbon::parse($student->dob)->format('Y-m-d') === $parsedInputDate;
            } catch (\Throwable $e) {
                return false;
            }
        });
    }

    /**
     * Check whether the logged-in parent owns this student record.
     */
    public function parentOwnsStudent(ParentAccount $parent, Admission $admission): bool
    {
        if ($admission->status !== 'Approved') {
            return false;
        }

        $parentMobile = $this->normalizeMobile($parent->mobile);
        if ($parentMobile === '') {
            return false;
        }

        return $this->normalizeMobile($admission->father_mobile) === $parentMobile
            || $this->normalizeMobile($admission->mother_mobile) === $parentMobile;
    }

    /**
     * Resolve parent display name from linked admission records.
     */
    public function resolveParentName(ParentAccount $parent, Collection $students): string
    {
        $parentMobile = $this->normalizeMobile($parent->mobile);
        foreach ($students as $student) {
            if ($this->normalizeMobile($student->father_mobile) === $parentMobile && ! empty($student->father_name)) {
                return trim((string) $student->father_name);
            }
            if ($this->normalizeMobile($student->mother_mobile) === $parentMobile && ! empty($student->mother_name)) {
                return trim((string) $student->mother_name);
            }
        }

        return $parent->parent_name ?: 'Parent / Guardian';
    }

    /**
     * Format student card payload for child switcher and profile views.
     */
    public function formatStudentCard(Admission $admission): array
    {
        $admission->loadMissing(['academicSession', 'enrollments.schoolClass', 'enrollments.academicSession']);

        $currentSession = AcademicSession::current();
        $activeEnrollment = null;

        if ($currentSession) {
            $activeEnrollment = $admission->enrollments
                ->where('academic_session_id', $currentSession->id)
                ->first();
        }
        if (! $activeEnrollment) {
            $activeEnrollment = $admission->enrollments->sortByDesc('academic_session_id')->first();
        }

        return [
            'id' => $admission->id,
            'name' => $admission->name,
            'admission_no' => $admission->admission_no,
            'roll_no' => $activeEnrollment ? $activeEnrollment->roll_no : null,
            'class_name' => $activeEnrollment && $activeEnrollment->schoolClass
                ? $activeEnrollment->schoolClass->name
                : $admission->class,
            'session_id' => $activeEnrollment && $activeEnrollment->academicSession
                ? $activeEnrollment->academicSession->id
                : ($admission->academicSession ? $admission->academicSession->id : null),
            'session_name' => $activeEnrollment && $activeEnrollment->academicSession
                ? $activeEnrollment->academicSession->name
                : ($admission->academicSession ? $admission->academicSession->name : null),
            'dob' => $admission->dob,
            'dob_words' => $admission->dob_in_words,
            'gender' => $admission->gender,
            'blood_group' => $admission->blood_group,
            'category' => $admission->category,
            'caste' => $admission->caste,
            'father_name' => $admission->father_name,
            'father_mobile' => $admission->father_mobile,
            'mother_name' => $admission->mother_name,
            'mother_mobile' => $admission->mother_mobile,
            'address' => trim(implode(', ', array_filter([
                $admission->address_line_1,
                $admission->address_line_2,
                $admission->state,
                $admission->pin_code,
            ]))),
            'photo_url' => ! empty($admission->student_photo) ? asset($admission->student_photo) : null,
        ];
    }

    /**
     * Build dashboard overview for a child: profile, latest published exam summary, rank, and progress trend.
     */
    public function getChildOverview(Admission $admission): array
    {
        $history = $this->resultService->getStudentHistory($admission, true);

        $examsSummary = $history->map(function (array $entry) use ($admission) {
            /** @var Exam $exam */
            $exam = $entry['exam'];
            $rank = $this->resolveStudentRankInExam($admission, $exam);

            return [
                'exam_id' => $exam->id,
                'exam_name' => $exam->name,
                'exam_type' => $exam->examType ? $exam->examType->name : null,
                'session_id' => $exam->academic_session_id,
                'session_name' => $exam->academicSession ? $exam->academicSession->name : null,
                'class_name' => $exam->schoolClass ? $exam->schoolClass->name : $admission->class,
                'start_date' => $exam->start_date ? $exam->start_date->format('Y-m-d') : null,
                'evaluated_subjects' => $entry['evaluated_subjects'],
                'total_subjects' => $entry['total_subjects'],
                'total_max_marks' => $entry['total_max_marks'],
                'total_obtained_marks' => $entry['total_obtained_marks'],
                'percentage' => $entry['percentage'],
                'overall_grade' => $entry['overall_grade'],
                'overall_grade_description' => $entry['overall_grade_description'],
                'result_status' => $entry['result_status'],
                'rank' => $rank,
                'pdf_download_url' => URL::temporarySignedRoute(
                    'api.v1.parent.signedMarksheetPdf',
                    now()->addMinutes(30),
                    ['admission' => $admission->id, 'exam' => $exam->id]
                ),
            ];
        })->values();

        $latestExam = $examsSummary->first();
        $latestDetailed = $history->first();

        $latestSubjects = [];
        if ($latestDetailed && ! empty($latestDetailed['subject_rows'])) {
            foreach ($latestDetailed['subject_rows'] as $row) {
                $latestSubjects[] = [
                    'subject_name' => $row['subject'] ? $row['subject']->name : 'Subject',
                    'subject_code' => $row['subject'] ? $row['subject']->code : null,
                    'max_marks' => $row['max_marks'],
                    'pass_marks' => $row['pass_marks'],
                    'obtained_marks' => $row['obtained_marks'],
                    'attendance_status' => $row['attendance_status'],
                    'grade' => $row['grade'],
                    'passed' => $row['passed'],
                    'remarks' => $row['remarks'],
                ];
            }
        }

        // Chronological order for chart display (oldest to newest)
        $trend = $examsSummary->reverse()->values()->all();

        $bestPercentage = $examsSummary->max('percentage');

        return [
            'student' => $this->formatStudentCard($admission),
            'stats' => [
                'published_exams_count' => $examsSummary->count(),
                'latest_percentage' => $latestExam ? $latestExam['percentage'] : null,
                'latest_grade' => $latestExam ? $latestExam['overall_grade'] : null,
                'latest_rank' => $latestExam ? $latestExam['rank'] : null,
                'latest_status' => $latestExam ? $latestExam['result_status'] : null,
                'best_percentage' => $bestPercentage,
            ],
            'latest_exam' => $latestExam,
            'latest_subjects' => $latestSubjects,
            'progress_trend' => $trend,
        ];
    }

    /**
     * Build full academic progress report across all published exams for a student.
     */
    public function getChildProgress(Admission $admission): array
    {
        $history = $this->resultService->getStudentHistory($admission, true);

        $exams = $history->map(function (array $entry) use ($admission) {
            /** @var Exam $exam */
            $exam = $entry['exam'];
            $rank = $this->resolveStudentRankInExam($admission, $exam);

            $subjects = [];
            foreach ($entry['subject_rows'] as $row) {
                $subjects[] = [
                    'subject_id' => $row['subject'] ? $row['subject']->id : null,
                    'subject_name' => $row['subject'] ? $row['subject']->name : 'Subject',
                    'subject_code' => $row['subject'] ? $row['subject']->code : null,
                    'max_marks' => $row['max_marks'],
                    'pass_marks' => $row['pass_marks'],
                    'obtained_marks' => $row['obtained_marks'],
                    'attendance_status' => $row['attendance_status'],
                    'grade' => $row['grade'],
                    'passed' => $row['passed'],
                    'remarks' => $row['remarks'],
                ];
            }

            return [
                'exam_id' => $exam->id,
                'exam_name' => $exam->name,
                'exam_type' => $exam->examType ? $exam->examType->name : null,
                'session_id' => $exam->academic_session_id,
                'session_name' => $exam->academicSession ? $exam->academicSession->name : null,
                'class_name' => $exam->schoolClass ? $exam->schoolClass->name : $admission->class,
                'roll_no' => $entry['enrollment'] ? $entry['enrollment']->roll_no : null,
                'start_date' => $exam->start_date ? $exam->start_date->format('Y-m-d') : null,
                'evaluated_subjects' => $entry['evaluated_subjects'],
                'total_subjects' => $entry['total_subjects'],
                'total_max_marks' => $entry['total_max_marks'],
                'total_obtained_marks' => $entry['total_obtained_marks'],
                'percentage' => $entry['percentage'],
                'overall_grade' => $entry['overall_grade'],
                'overall_grade_description' => $entry['overall_grade_description'],
                'result_status' => $entry['result_status'],
                'rank' => $rank,
                'subjects' => $subjects,
                'pdf_download_url' => URL::temporarySignedRoute(
                    'api.v1.parent.signedMarksheetPdf',
                    now()->addMinutes(30),
                    ['admission' => $admission->id, 'exam' => $exam->id]
                ),
            ];
        })->values()->all();

        return [
            'student' => $this->formatStudentCard($admission),
            'exams' => $exams,
        ];
    }

    /**
     * Resolve published rank for a student in a specific exam.
     */
    protected function resolveStudentRankInExam(Admission $admission, Exam $exam): ?int
    {
        if (! $exam->academicSession || ! $exam->schoolClass) {
            return null;
        }

        $report = $this->resultService->getClassExamResults(
            $exam->academicSession,
            $exam->schoolClass,
            $exam,
            true,
            null
        );

        $match = $report['results']->first(function ($item) use ($admission) {
            return isset($item['admission']) && (int) $item['admission']->id === (int) $admission->id;
        });

        return $match ? ($match['rank'] ?? null) : null;
    }

    protected function parseFlexibleDate(string $input): ?string
    {
        $formats = ['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'];
        foreach ($formats as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $input);
                if ($dt !== false) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // try next format
            }
        }

        try {
            return Carbon::parse($input)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
