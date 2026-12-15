<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\GradingRule;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\StudentMark;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarksEntryService
{
    /**
     * Load enrolled students, exam subject config, and existing marks for marks entry.
     */
    public function getSheetData(AcademicSession $session, SchoolClass $schoolClass, Exam $exam, Subject $subject): array
    {
        $examSubject = $this->resolveExamSubject($session, $schoolClass, $exam, $subject);

        $enrollments = StudentEnrollment::with('admission')
            ->where('academic_session_id', $session->id)
            ->where('school_class_id', $schoolClass->id)
            ->whereIn('status', ['Active', 'Promoted'])
            ->get()
            ->sortBy(function (StudentEnrollment $enrollment) {
                $idVal = $enrollment->roll_no ?: ($enrollment->admission->admission_no ?? '');
                $numericPart = is_numeric($idVal) ? str_pad((string) intval($idVal), 10, '0', STR_PAD_LEFT) : '9999999999';
                return $numericPart . '_' . strtolower($enrollment->admission->name ?? '');
            })
            ->values();

        $existingMarks = StudentMark::where('exam_id', $exam->id)
            ->where('subject_id', $subject->id)
            ->get()
            ->keyBy('admission_id');

        $isPublished = $existingMarks->contains(function (StudentMark $mark) {
            return $mark->status === 'Published';
        });

        $rows = $enrollments->map(function (StudentEnrollment $enrollment) use ($existingMarks, $examSubject) {
            $mark = $existingMarks->get($enrollment->admission_id);

            return [
                'enrollment' => $enrollment,
                'admission' => $enrollment->admission,
                'mark' => $mark,
                'max_marks' => $examSubject->max_marks,
                'obtained_marks' => $mark ? $mark->obtained_marks : null,
                'attendance_status' => $mark ? $mark->attendance_status : 'Present',
                'grade' => $mark ? $mark->grade : null,
                'remarks' => $mark ? $mark->remarks : '',
                'status' => $mark ? $mark->status : 'Draft',
            ];
        });

        $gradingRules = GradingRule::where('is_active', true)
            ->orderByDesc('min_percentage')
            ->get();

        return [
            'examSubject' => $examSubject,
            'rows' => $rows,
            'isPublished' => $isPublished,
            'gradingRules' => $gradingRules,
        ];
    }

    /**
     * Bulk save (Draft) or Publish marks for all submitted students inside a transaction.
     */
    public function saveBulk(
        AcademicSession $session,
        SchoolClass $schoolClass,
        Exam $exam,
        Subject $subject,
        array $entries,
        string $action,
        ?int $userId = null
    ): array {
        $examSubject = $this->resolveExamSubject($session, $schoolClass, $exam, $subject);

        if (! in_array($action, ['draft', 'publish'], true)) {
            throw ValidationException::withMessages([
                'action' => 'Invalid save action specified.',
            ]);
        }

        return DB::transaction(function () use ($session, $schoolClass, $exam, $subject, $examSubject, $entries, $action, $userId) {
            $alreadyPublished = StudentMark::where('exam_id', $exam->id)
                ->where('subject_id', $subject->id)
                ->where('status', 'Published')
                ->exists();

            if ($alreadyPublished) {
                throw ValidationException::withMessages([
                    'marks' => 'Marks for this subject are already published. Reopen marks for editing before updating.',
                ]);
            }

            $validEnrollments = StudentEnrollment::with('admission')
                ->where('academic_session_id', $session->id)
                ->where('school_class_id', $schoolClass->id)
                ->whereIn('status', ['Active', 'Promoted'])
                ->get()
                ->keyBy('admission_id');

            $errors = [];
            $seenAdmissions = [];
            $maxMarks = (float) $examSubject->max_marks;
            $status = $action === 'publish' ? 'Published' : 'Draft';
            $publishedAt = $action === 'publish' ? now() : null;
            $publishedBy = $action === 'publish' ? $userId : null;
            $savedRecords = [];

            foreach ($entries as $index => $entry) {
                $admissionId = (int) ($entry['admission_id'] ?? 0);
                if (! $validEnrollments->has($admissionId)) {
                    $errors["entries.{$index}.admission_id"] = 'Selected student is not enrolled in this class and academic session.';
                    continue;
                }

                if (isset($seenAdmissions[$admissionId])) {
                    $errors["entries.{$index}.admission_id"] = 'Duplicate student mark entry detected in submission.';
                    continue;
                }
                $seenAdmissions[$admissionId] = true;

                $attendance = $entry['attendance_status'] ?? 'Present';
                if (! in_array($attendance, ['Present', 'Absent', 'Medical', 'Exempt'], true)) {
                    $errors["entries.{$index}.attendance_status"] = 'Invalid exam attendance status.';
                    continue;
                }

                $rawObtained = $entry['obtained_marks'] ?? null;
                $obtainedMarks = null;
                $grade = null;
                $studentName = $validEnrollments->get($admissionId)->admission->name ?? "Student #{$admissionId}";

                if ($attendance === 'Present') {
                    if ($rawObtained === '' || $rawObtained === null) {
                        if ($action === 'publish') {
                            $errors["entries.{$index}.obtained_marks"] = "Obtained marks are required for {$studentName} before publishing (or mark as Absent/Exempt).";
                            continue;
                        }
                    } else {
                        if (! is_numeric($rawObtained)) {
                            $errors["entries.{$index}.obtained_marks"] = "Obtained marks for {$studentName} must be a valid number.";
                            continue;
                        }
                        $obtainedMarks = round((float) $rawObtained, 2);
                        if ($obtainedMarks < 0) {
                            $errors["entries.{$index}.obtained_marks"] = "Obtained marks for {$studentName} cannot be negative.";
                            continue;
                        }
                        if ($obtainedMarks > $maxMarks) {
                            $errors["entries.{$index}.obtained_marks"] = "Obtained marks ({$obtainedMarks}) for {$studentName} cannot exceed maximum marks ({$maxMarks}).";
                            continue;
                        }

                        if ($examSubject->is_grading_enabled && $maxMarks > 0) {
                            $percentage = ($obtainedMarks / $maxMarks) * 100;
                            $rule = GradingRule::resolveForPercentage($percentage);
                            $grade = $rule ? $rule->grade : null;
                        }
                    }
                }

                $enrollment = $validEnrollments->get($admissionId);
                $remarks = isset($entry['remarks']) ? trim((string) $entry['remarks']) : null;
                if ($remarks === '') {
                    $remarks = null;
                }

                $savedRecords[] = StudentMark::updateOrCreate(
                    [
                        'exam_id' => $exam->id,
                        'subject_id' => $subject->id,
                        'admission_id' => $admissionId,
                    ],
                    [
                        'academic_session_id' => $session->id,
                        'school_class_id' => $schoolClass->id,
                        'exam_subject_id' => $examSubject->id,
                        'student_enrollment_id' => $enrollment->id,
                        'max_marks' => $maxMarks,
                        'obtained_marks' => $obtainedMarks,
                        'attendance_status' => $attendance,
                        'grade' => $grade,
                        'remarks' => $remarks,
                        'status' => $status,
                        'entered_by' => $userId,
                        'published_at' => $publishedAt,
                        'published_by' => $publishedBy,
                    ]
                );
            }

            if (! empty($errors)) {
                throw ValidationException::withMessages($errors);
            }

            return [
                'count' => count($savedRecords),
                'status' => $status,
                'records' => $savedRecords,
            ];
        });
    }

    /**
     * Reopen published marks for editing (sets status back to Draft).
     */
    public function reopenMarks(AcademicSession $session, SchoolClass $schoolClass, Exam $exam, Subject $subject): int
    {
        $this->resolveExamSubject($session, $schoolClass, $exam, $subject);

        return DB::transaction(function () use ($exam, $subject) {
            return StudentMark::where('exam_id', $exam->id)
                ->where('subject_id', $subject->id)
                ->update([
                    'status' => 'Draft',
                    'published_at' => null,
                    'published_by' => null,
                ]);
        });
    }

    /**
     * Verify hierarchy consistency across session, class, exam, and subject.
     */
    protected function resolveExamSubject(AcademicSession $session, SchoolClass $schoolClass, Exam $exam, Subject $subject): ExamSubject
    {
        if ((int) $exam->academic_session_id !== (int) $session->id || (int) $exam->school_class_id !== (int) $schoolClass->id) {
            throw ValidationException::withMessages([
                'exam_id' => 'The selected examination does not belong to the chosen academic session and class.',
            ]);
        }

        $examSubject = ExamSubject::where('exam_id', $exam->id)
            ->where('subject_id', $subject->id)
            ->first();

        if (! $examSubject) {
            throw ValidationException::withMessages([
                'subject_id' => 'The selected subject is not configured for this examination.',
            ]);
        }

        return $examSubject;
    }
}
