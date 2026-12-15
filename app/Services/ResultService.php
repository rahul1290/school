<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\GradingRule;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\StudentMark;
use Illuminate\Support\Collection;

class ResultService
{
    /**
     * Generate class-wise examination results with totals, percentages, grades, and rankings.
     */
    public function getClassExamResults(
        AcademicSession $session,
        SchoolClass $schoolClass,
        Exam $exam,
        bool $publishedOnly = true,
        ?string $search = null
    ): array {
        $examSubjects = $exam->examSubjects()->with('subject')->get();

        $enrollmentsQuery = StudentEnrollment::with('admission')
            ->where('academic_session_id', $session->id)
            ->where('school_class_id', $schoolClass->id)
            ->whereIn('status', ['Active', 'Promoted']);

        if ($search) {
            $enrollmentsQuery->where(function ($q) use ($search) {
                $q->where('roll_no', 'like', "%{$search}%")
                  ->orWhereHas('admission', function ($aq) use ($search) {
                      $aq->where('name', 'like', "%{$search}%")
                         ->orWhere('admission_no', 'like', "%{$search}%");
                  });
            });
        }

        $enrollments = $enrollmentsQuery->get()->sortBy(function (StudentEnrollment $e) {
            $idVal = $e->roll_no ?: ($e->admission->admission_no ?? '');
            $num = is_numeric($idVal) ? str_pad((string) intval($idVal), 10, '0', STR_PAD_LEFT) : '9999999999';
            return $num . '_' . strtolower($e->admission->name ?? '');
        })->values();

        $marksQuery = StudentMark::where('exam_id', $exam->id);
        if ($publishedOnly) {
            $marksQuery->where('status', 'Published');
        }
        $marksByStudent = $marksQuery->get()->groupBy('admission_id');

        $gradingRules = GradingRule::where('is_active', true)->orderByDesc('min_percentage')->get();

        $studentResults = $enrollments->map(function (StudentEnrollment $enrollment) use ($examSubjects, $marksByStudent, $gradingRules) {
            $studentMarks = $marksByStudent->get($enrollment->admission_id, collect())->keyBy('subject_id');

            return $this->computeStudentResult($enrollment, $examSubjects, $studentMarks, $gradingRules);
        });

        // Assign standard competition rank among evaluated students (Pass first, then highest obtained/percentage)
        $ranked = $studentResults
            ->filter(fn ($r) => $r['evaluated_subjects'] > 0 && $r['result_status'] === 'Pass')
            ->sortByDesc('percentage')
            ->values();

        $ranksByAdmission = [];
        $currentRank = 0;
        $lastPct = null;
        foreach ($ranked as $idx => $item) {
            if ($lastPct === null || $item['percentage'] < $lastPct) {
                $currentRank = $idx + 1;
                $lastPct = $item['percentage'];
            }
            $ranksByAdmission[$item['admission']->id] = $currentRank;
        }

        $studentResults = $studentResults->map(function ($item) use ($ranksByAdmission) {
            $item['rank'] = $ranksByAdmission[$item['admission']->id] ?? null;
            return $item;
        });

        $evaluated = $studentResults->where('evaluated_subjects', '>', 0);
        $passed = $studentResults->where('result_status', 'Pass')->count();
        $failed = $studentResults->where('result_status', 'Fail')->count();
        $pending = $studentResults->where('result_status', 'Pending')->count();

        $summary = [
            'total_students' => $studentResults->count(),
            'evaluated_students' => $evaluated->count(),
            'passed_count' => $passed,
            'failed_count' => $failed,
            'pending_count' => $pending,
            'average_percentage' => $evaluated->count() > 0 ? round($evaluated->avg('percentage'), 2) : null,
            'highest_percentage' => $evaluated->count() > 0 ? round($evaluated->max('percentage'), 2) : null,
        ];

        return [
            'examSubjects' => $examSubjects,
            'results' => $studentResults,
            'summary' => $summary,
        ];
    }

    /**
     * Build a single student's marksheet for a specific exam.
     */
    public function getStudentMarksheet(Admission $admission, Exam $exam, bool $publishedOnly = false): array
    {
        $exam->load(['academicSession', 'schoolClass', 'examType']);
        $examSubjects = $exam->examSubjects()->with('subject')->get();

        $enrollment = StudentEnrollment::where('admission_id', $admission->id)
            ->where('academic_session_id', $exam->academic_session_id)
            ->first();

        $marksQuery = StudentMark::where('exam_id', $exam->id)
            ->where('admission_id', $admission->id);
        if ($publishedOnly) {
            $marksQuery->where('status', 'Published');
        }
        $studentMarks = $marksQuery->get()->keyBy('subject_id');

        $gradingRules = GradingRule::where('is_active', true)->orderByDesc('min_percentage')->get();

        $computed = $this->computeStudentResult($enrollment, $examSubjects, $studentMarks, $gradingRules, $admission);

        return array_merge($computed, [
            'exam' => $exam,
            'gradingRules' => $gradingRules,
        ]);
    }

    /**
     * Build a consolidated session marksheet (Quarterly / Half Yearly / Annual + any custom exams).
     */
    public function getConsolidatedSessionMarksheet(
        Admission $admission,
        AcademicSession $session,
        bool $publishedOnly = false,
        ?Exam $onlyExam = null
    ): array {
        $enrollment = StudentEnrollment::with(['schoolClass', 'academicSession'])
            ->where('admission_id', $admission->id)
            ->where('academic_session_id', $session->id)
            ->first();

        $schoolClass = $onlyExam
            ? ($onlyExam->schoolClass ?? SchoolClass::find($onlyExam->school_class_id))
            : ($enrollment && $enrollment->schoolClass
                ? $enrollment->schoolClass
                : SchoolClass::where('code', $admission->class)->first());

        $exams = collect();
        if ($onlyExam) {
            $onlyExam->load(['examType', 'examSubjects.subject']);
            $exams->push($onlyExam);
        } elseif ($schoolClass) {
            $exams = Exam::with(['examType', 'examSubjects.subject'])
                ->where('academic_session_id', $session->id)
                ->where('school_class_id', $schoolClass->id)
                ->where('status', 'Active')
                ->get()
                ->sortBy(function (Exam $ex) {
                    return sprintf('%04d_%s_%06d', $ex->examType->sort_order ?? 99, optional($ex->start_date)->format('Ymd') ?? '99999999', $ex->id);
                })
                ->values();
        }

        // Build exam columns (always show Quarterly, Half Yearly, Annual in consolidated mode)
        $columns = [];
        $usedExamIds = [];

        if ($onlyExam) {
            $columns[] = [
                'label' => $this->shortenExamLabel($onlyExam),
                'exam' => $onlyExam,
            ];
            $usedExamIds[] = $onlyExam->id;
        } else {
            $standardSlots = [
                ['code' => 'QUARTERLY', 'keyword' => 'quarter', 'label' => 'Quarterly'],
                ['code' => 'HALF_YEARLY', 'keyword' => 'half', 'label' => 'Half Yearly'],
                ['code' => 'ANNUAL', 'keyword' => 'annual', 'label' => 'Annual'],
            ];

            foreach ($standardSlots as $slot) {
                $matched = $exams->first(function (Exam $ex) use ($slot, $usedExamIds) {
                    if (in_array($ex->id, $usedExamIds, true)) {
                        return false;
                    }
                    $code = strtoupper((string) ($ex->examType->code ?? ''));
                    $name = strtolower((string) ($ex->examType->name ?? $ex->name));
                    return $code === $slot['code'] || strpos($name, $slot['keyword']) !== false;
                });

                if ($matched) {
                    $usedExamIds[] = $matched->id;
                }

                $columns[] = [
                    'label' => $slot['label'],
                    'exam' => $matched,
                ];
            }

            foreach ($exams as $ex) {
                if (! in_array($ex->id, $usedExamIds, true)) {
                    $columns[] = [
                        'label' => $this->shortenExamLabel($ex),
                        'exam' => $ex,
                    ];
                    $usedExamIds[] = $ex->id;
                }
            }
        }

        // Collect subjects across exams + class subjects in class sort order
        $subjectMap = collect();
        if ($schoolClass && ! $onlyExam) {
            $classSubjects = $schoolClass->subjects()->where('subjects.status', 'Active')->get();
            foreach ($classSubjects as $sub) {
                $subjectMap->put($sub->id, $sub);
            }
        }

        foreach ($columns as $col) {
            if (! $col['exam']) {
                continue;
            }
            foreach ($col['exam']->examSubjects as $es) {
                if ($es->subject && ! $subjectMap->has($es->subject_id)) {
                    $subjectMap->put($es->subject_id, $es->subject);
                }
            }
        }

        // Load marks for this student in this session
        $marksQuery = StudentMark::where('admission_id', $admission->id)
            ->where('academic_session_id', $session->id);
        if ($publishedOnly) {
            $marksQuery->where('status', 'Published');
        }
        if ($onlyExam) {
            $marksQuery->where('exam_id', $onlyExam->id);
        }

        $marksByExamSubject = [];
        foreach ($marksQuery->get() as $mark) {
            $marksByExamSubject[$mark->exam_id][$mark->subject_id] = $mark;
        }

        $gradingRules = GradingRule::where('is_active', true)->orderByDesc('min_percentage')->get();

        // Build matrix rows and per-column totals
        $columnTotals = [];
        foreach ($columns as $colIdx => $col) {
            $exam = $col['exam'];
            $columnTotals[$colIdx] = [
                'configured_max' => 0.0,
                'has_configured' => false,
                'evaluated_max' => 0.0,
                'obtained_total' => 0.0,
                'has_marks' => false,
                'has_failure' => false,
                'percentage' => null,
                'grade' => null,
            ];

            if ($exam) {
                foreach ($exam->examSubjects as $es) {
                    $columnTotals[$colIdx]['configured_max'] += (float) $es->max_marks;
                    $columnTotals[$colIdx]['has_configured'] = true;
                }
            }
        }

        $subjectRows = [];
        foreach ($subjectMap as $subject) {
            $cells = [];
            foreach ($columns as $colIdx => $col) {
                $exam = $col['exam'];
                $examSubject = $exam ? $exam->examSubjects->firstWhere('subject_id', $subject->id) : null;
                $mark = $exam ? ($marksByExamSubject[$exam->id][$subject->id] ?? null) : null;

                $maxMarks = $examSubject ? (float) $examSubject->max_marks : null;
                $obtainedDisplay = null;
                $isFailed = false;

                if ($mark && $examSubject) {
                    if ($mark->attendance_status === 'Exempt') {
                        $obtainedDisplay = 'EX';
                    } elseif (in_array($mark->attendance_status, ['Absent', 'Medical'], true)) {
                        $obtainedDisplay = $mark->attendance_status === 'Absent' ? 'AB' : 'ML';
                        $columnTotals[$colIdx]['has_marks'] = true;
                        $columnTotals[$colIdx]['evaluated_max'] += (float) $examSubject->max_marks;
                        $columnTotals[$colIdx]['has_failure'] = true;
                        $isFailed = true;
                    } elseif ($mark->obtained_marks !== null) {
                        $obtained = (float) $mark->obtained_marks;
                        $obtainedDisplay = $obtained;
                        $columnTotals[$colIdx]['has_marks'] = true;
                        $columnTotals[$colIdx]['evaluated_max'] += (float) $examSubject->max_marks;
                        $columnTotals[$colIdx]['obtained_total'] += $obtained;

                        if ($examSubject->pass_marks !== null && $obtained < (float) $examSubject->pass_marks) {
                            $isFailed = true;
                            $columnTotals[$colIdx]['has_failure'] = true;
                        }
                    }
                }

                $cells[$colIdx] = [
                    'max_marks' => $maxMarks,
                    'mark' => $mark,
                    'obtained_display' => $obtainedDisplay,
                    'is_failed' => $isFailed,
                ];
            }

            $subjectRows[] = [
                'subject' => $subject,
                'cells' => $cells,
            ];
        }

        // Compute overall grade per exam column
        foreach ($columns as $colIdx => $col) {
            $tot = &$columnTotals[$colIdx];
            if ($tot['has_marks'] && $tot['evaluated_max'] > 0) {
                $pct = round(($tot['obtained_total'] / $tot['evaluated_max']) * 100, 2);
                $tot['percentage'] = $pct;
                $rule = $this->matchRule($gradingRules, $pct);
                $tot['grade'] = $rule ? $rule->grade : null;
            }
        }
        unset($tot);

        return [
            'admission' => $admission,
            'session' => $session,
            'schoolClass' => $schoolClass,
            'enrollment' => $enrollment,
            'columns' => $columns,
            'subjectRows' => $subjectRows,
            'columnTotals' => $columnTotals,
            'onlyExam' => $onlyExam,
        ];
    }

    protected function shortenExamLabel(Exam $exam): string
    {
        $name = trim($exam->name);
        $map = [
            'quarterly examination' => 'Quarterly',
            'half-yearly examination' => 'Half Yearly',
            'half yearly examination' => 'Half Yearly',
            'annual examination' => 'Annual',
        ];

        $key = strtolower($name);
        return $map[$key] ?? $name;
    }

    /**
     * Retrieve all historical exam results for a student across every academic session.
     */
    public function getStudentHistory(Admission $admission, bool $publishedOnly = false): Collection
    {
        $enrollments = StudentEnrollment::with(['academicSession', 'schoolClass'])
            ->where('admission_id', $admission->id)
            ->orderByDesc('academic_session_id')
            ->get();

        $marksQuery = StudentMark::with(['exam.examType', 'exam.academicSession', 'exam.schoolClass'])
            ->where('admission_id', $admission->id);

        if ($publishedOnly) {
            $marksQuery->where('status', 'Published');
        }

        $marksGroupedByExam = $marksQuery->get()->groupBy('exam_id');
        $gradingRules = GradingRule::where('is_active', true)->orderByDesc('min_percentage')->get();

        $history = collect();

        foreach ($enrollments as $enrollment) {
            $exams = Exam::with(['examType', 'examSubjects.subject', 'academicSession', 'schoolClass'])
                ->where('academic_session_id', $enrollment->academic_session_id)
                ->where('school_class_id', $enrollment->school_class_id)
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->get();

            foreach ($exams as $exam) {
                $studentMarks = $marksGroupedByExam->get($exam->id, collect())->keyBy('subject_id');
                if ($studentMarks->isEmpty() && $publishedOnly) {
                    continue;
                }

                $computed = $this->computeStudentResult(
                    $enrollment,
                    $exam->examSubjects,
                    $studentMarks,
                    $gradingRules,
                    $admission
                );

                $history->push(array_merge($computed, [
                    'exam' => $exam,
                ]));
            }
        }

        return $history;
    }

    /**
     * Compute aggregate totals, percentage, grade, and pass/fail status for one student.
     */
    protected function computeStudentResult(
        ?StudentEnrollment $enrollment,
        Collection $examSubjects,
        Collection $studentMarks,
        Collection $gradingRules,
        ?Admission $fallbackAdmission = null
    ): array {
        $admission = $enrollment ? $enrollment->admission : $fallbackAdmission;

        $totalMaxMarks = 0.0;
        $totalObtainedMarks = 0.0;
        $evaluatedSubjects = 0;
        $hasFailure = false;
        $hasUnpublished = false;
        $subjectRows = [];

        foreach ($examSubjects as $examSubject) {
            $mark = $studentMarks->get($examSubject->subject_id);
            $max = (float) $examSubject->max_marks;
            $passMarks = $examSubject->pass_marks !== null ? (float) $examSubject->pass_marks : null;

            $attendance = $mark ? $mark->attendance_status : null;
            $obtained = $mark ? $mark->obtained_marks : null;
            $grade = $mark ? $mark->grade : null;
            $status = $mark ? $mark->status : null;
            $subjectPassed = null;

            if ($mark) {
                if ($status !== 'Published') {
                    $hasUnpublished = true;
                }

                if ($attendance === 'Exempt') {
                    $subjectPassed = true;
                } elseif (in_array($attendance, ['Absent', 'Medical'], true)) {
                    $evaluatedSubjects++;
                    $totalMaxMarks += $max;
                    $subjectPassed = false;
                    $hasFailure = true;
                } elseif ($obtained !== null) {
                    $evaluatedSubjects++;
                    $totalMaxMarks += $max;
                    $totalObtainedMarks += (float) $obtained;

                    if ($passMarks !== null) {
                        $subjectPassed = ((float) $obtained >= $passMarks);
                    } elseif ($examSubject->is_grading_enabled && $max > 0) {
                        $pct = ((float) $obtained / $max) * 100;
                        $rule = $this->matchRule($gradingRules, $pct);
                        $grade = $grade ?? ($rule ? $rule->grade : null);
                        $subjectPassed = $rule ? $rule->is_passing : true;
                    } else {
                        $subjectPassed = true;
                    }

                    if (! $subjectPassed) {
                        $hasFailure = true;
                    }
                }
            }

            $subjectRows[] = [
                'exam_subject' => $examSubject,
                'subject' => $examSubject->subject,
                'mark' => $mark,
                'max_marks' => $max,
                'pass_marks' => $passMarks,
                'obtained_marks' => $obtained,
                'attendance_status' => $attendance,
                'grade' => $grade,
                'remarks' => $mark ? $mark->remarks : null,
                'status' => $status,
                'passed' => $subjectPassed,
            ];
        }

        $percentage = $totalMaxMarks > 0 ? round(($totalObtainedMarks / $totalMaxMarks) * 100, 2) : null;
        $overallRule = $percentage !== null ? $this->matchRule($gradingRules, $percentage) : null;
        $overallGrade = $overallRule ? $overallRule->grade : null;

        if ($evaluatedSubjects === 0) {
            $resultStatus = 'Pending';
        } elseif ($hasFailure || ($overallRule && ! $overallRule->is_passing)) {
            $resultStatus = 'Fail';
        } else {
            $resultStatus = 'Pass';
        }

        return [
            'enrollment' => $enrollment,
            'admission' => $admission,
            'subject_rows' => $subjectRows,
            'evaluated_subjects' => $evaluatedSubjects,
            'total_subjects' => $examSubjects->count(),
            'total_max_marks' => round($totalMaxMarks, 2),
            'total_obtained_marks' => round($totalObtainedMarks, 2),
            'percentage' => $percentage,
            'overall_grade' => $overallGrade,
            'overall_grade_description' => $overallRule ? $overallRule->description : null,
            'result_status' => $resultStatus,
            'has_unpublished' => $hasUnpublished,
            'rank' => null,
        ];
    }

    protected function matchRule(Collection $rules, float $percentage): ?GradingRule
    {
        $rounded = round($percentage, 2);

        return $rules->first(function (GradingRule $rule) use ($rounded) {
            return $rule->is_active && $rule->min_percentage <= $rounded && $rule->max_percentage >= $rounded;
        });
    }
}
