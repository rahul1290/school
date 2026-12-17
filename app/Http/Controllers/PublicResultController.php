<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\StudentMark;
use App\Services\ResultService;
use Illuminate\Http\Request;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class PublicResultController extends Controller
{
    /** @var ResultService */
    protected $resultService;

    public function __construct(ResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    public function index(Request $request)
    {
        return view('results', $this->resolveResultData($request));
    }

    /**
     * Public "Our Toppers" page displaying 1st & 2nd rankers across all active classes.
     */
    public function toppers(Request $request)
    {
        $sessions = AcademicSession::orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $classes = SchoolClass::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $examTypes = ExamType::where('status', 'Active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $currentSession = AcademicSession::current() ?: $sessions->first();
        $selectedSessionId = $request->filled('academic_session_id')
            ? (int) $request->input('academic_session_id')
            : ($currentSession ? $currentSession->id : null);

        $selectedExamTypeId = $request->filled('exam_type_id')
            ? (int) $request->input('exam_type_id')
            : null;

        $selectedSession = $selectedSessionId ? $sessions->firstWhere('id', $selectedSessionId) : null;
        $selectedExamType = $selectedExamTypeId ? $examTypes->firstWhere('id', $selectedExamTypeId) : null;

        $classToppers = collect();

        if ($selectedSession) {
            foreach ($classes as $cls) {
                $examsQuery = Exam::with('examType')
                    ->withCount(['marks as published_marks_count' => function ($q) {
                        $q->where('status', 'Published');
                    }])
                    ->where('academic_session_id', $selectedSession->id)
                    ->where('school_class_id', $cls->id)
                    ->where('status', 'Active');

                if ($selectedExamTypeId) {
                    $examsQuery->where('exam_type_id', $selectedExamTypeId);
                }

                $publishedExams = $examsQuery->get()
                    ->filter(function (Exam $ex) {
                        return (int) $ex->published_marks_count > 0;
                    })
                    ->sortBy(function (Exam $ex) {
                        return sprintf(
                            '%04d_%s_%06d',
                            $ex->examType ? $ex->examType->sort_order : 99,
                            $ex->start_date ? $ex->start_date->format('Ymd') : '99999999',
                            $ex->id
                        );
                    })
                    ->values();

                $exam = $publishedExams->last();
                $first = null;
                $second = null;
                $third = null;

                if ($exam) {
                    $report = $this->resultService->getClassExamResults(
                        $selectedSession,
                        $cls,
                        $exam,
                        true,
                        null
                    );

                    $passToppers = $report['results']
                        ->filter(function ($item) {
                            return $item['evaluated_subjects'] > 0 && $item['result_status'] === 'Pass';
                        })
                        ->sort(function ($a, $b) {
                            $pctCmp = $b['percentage'] <=> $a['percentage'];
                            if ($pctCmp !== 0) {
                                return $pctCmp;
                            }
                            $totCmp = $b['total_obtained_marks'] <=> $a['total_obtained_marks'];
                            if ($totCmp !== 0) {
                                return $totCmp;
                            }
                            return ($a['rank'] ?? 999) <=> ($b['rank'] ?? 999);
                        })
                        ->values();

                    $first = $passToppers->get(0);
                    $second = $passToppers->get(1);
                    $third = $passToppers->get(2);
                }

                $classToppers->push([
                    'schoolClass' => $cls,
                    'exam' => $exam,
                    'first' => $first,
                    'second' => $second,
                    'third' => $third ?? null,
                ]);
            }
        }

        return view('toppers', compact(
            'sessions',
            'examTypes',
            'selectedSessionId',
            'selectedExamTypeId',
            'selectedSession',
            'selectedExamType',
            'classToppers'
        ));
    }

    /**
     * Public printable marksheet for an individual student (Published marks only).
     */
    public function marksheet(Request $request, Admission $admission, Exam $exam)
    {
        $this->ensureStudentHasPublishedMarks($admission, $exam);

        $mode = $request->input('mode', 'consolidated') === 'single' ? 'single' : 'consolidated';
        $session = $exam->academicSession ?: AcademicSession::findOrFail($exam->academic_session_id);

        $marksheet = $this->resultService->getConsolidatedSessionMarksheet(
            $admission,
            $session,
            true,
            $mode === 'single' ? $exam : null
        );

        return view('admin.results.marksheet', [
            'marksheet' => $marksheet,
            'publishedOnly' => true,
            'mode' => $mode,
            'selectedExam' => $exam,
            'isPublic' => true,
        ]);
    }

    /**
     * Download an individual student's published marksheet as PDF.
     */
    public function downloadStudent(Request $request, Admission $admission, Exam $exam)
    {
        $this->ensureStudentHasPublishedMarks($admission, $exam);

        $mode = $request->input('mode', 'consolidated') === 'single' ? 'single' : 'consolidated';
        $session = $exam->academicSession ?: AcademicSession::findOrFail($exam->academic_session_id);

        $marksheet = $this->resultService->getConsolidatedSessionMarksheet(
            $admission,
            $session,
            true,
            $mode === 'single' ? $exam : null
        );

        $html = view('results_marksheet_pdf', [
            'marksheet' => $marksheet,
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 10,
            'tempDir' => sys_get_temp_dir(),
        ]);

        $mpdf->SetTitle('Marksheet - ' . $admission->name);
        $logoFile = public_path('images/logo.png');
        if (file_exists($logoFile)) {
            $mpdf->SetWatermarkImage($logoFile, 0.10, [95, 95], 'P');
            $mpdf->showWatermarkImage = true;
        }

        $mpdf->WriteHTML($html);
        $pdfContent = $mpdf->Output('', Destination::STRING_RETURN);

        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', $admission->name);
        $safeSession = preg_replace('/[^A-Za-z0-9_-]+/', '_', $session->name);
        $filename = trim($safeName . '_' . $safeSession . '_Marksheet.pdf', '_');

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    protected function ensureStudentHasPublishedMarks(Admission $admission, Exam $exam): void
    {
        $hasPublished = StudentMark::where('admission_id', $admission->id)
            ->where('exam_id', $exam->id)
            ->where('status', 'Published')
            ->exists();

        if (! $hasPublished) {
            abort(404);
        }
    }

    /**
     * Resolve session, class, published exams, toppers, and alphabetically sorted published rows.
     */
    protected function resolveResultData(Request $request): array
    {
        $sessions = AcademicSession::orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $classes = SchoolClass::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $currentSession = AcademicSession::current() ?: $sessions->first();

        // Auto-select current academic session when none is explicitly chosen
        $selectedSessionId = $request->filled('academic_session_id')
            ? (int) $request->input('academic_session_id')
            : ($currentSession ? $currentSession->id : null);

        $selectedClassId = $request->filled('school_class_id')
            ? (int) $request->input('school_class_id')
            : null;

        $selectedSession = $selectedSessionId ? $sessions->firstWhere('id', $selectedSessionId) : null;
        $selectedClass = $selectedClassId ? $classes->firstWhere('id', $selectedClassId) : null;
        $search = trim((string) $request->input('search', ''));

        $exams = collect();
        $selectedExam = null;
        $report = null;
        $topThree = collect();
        $displayResults = collect();

        if ($selectedSession && $selectedClass) {
            $exams = Exam::with('examType')
                ->withCount(['marks as published_marks_count' => function ($q) {
                    $q->where('status', 'Published');
                }])
                ->where('academic_session_id', $selectedSession->id)
                ->where('school_class_id', $selectedClass->id)
                ->where('status', 'Active')
                ->get()
                ->sortBy(function (Exam $ex) {
                    return sprintf(
                        '%04d_%s_%06d',
                        $ex->examType ? $ex->examType->sort_order : 99,
                        $ex->start_date ? $ex->start_date->format('Ymd') : '99999999',
                        $ex->id
                    );
                })
                ->values();

            $publishedExams = $exams->filter(function (Exam $ex) {
                return (int) $ex->published_marks_count > 0;
            })->values();

            $exams = $publishedExams->isNotEmpty() ? $publishedExams : $exams;

            if ($request->filled('exam_id')) {
                $selectedExam = $exams->firstWhere('id', (int) $request->input('exam_id'));
            }

            if (! $selectedExam && $exams->isNotEmpty()) {
                $selectedExam = $publishedExams->isNotEmpty()
                    ? $publishedExams->last()
                    : $exams->last();
            }

            if ($selectedExam) {
                $report = $this->resultService->getClassExamResults(
                    $selectedSession,
                    $selectedClass,
                    $selectedExam,
                    true,
                    null
                );

                // Only list students who have published marks for this exam
                $publishedResults = $report['results']->filter(function ($item) {
                    return $item['evaluated_subjects'] > 0;
                })->values();

                $topThree = $publishedResults
                    ->filter(function ($item) {
                        return $item['result_status'] === 'Pass';
                    })
                    ->sort(function ($a, $b) {
                        $pctCmp = $b['percentage'] <=> $a['percentage'];
                        if ($pctCmp !== 0) {
                            return $pctCmp;
                        }
                        $totCmp = $b['total_obtained_marks'] <=> $a['total_obtained_marks'];
                        if ($totCmp !== 0) {
                            return $totCmp;
                        }
                        return ($a['rank'] ?? 999) <=> ($b['rank'] ?? 999);
                    })
                    ->take(3)
                    ->values();

                if ($search !== '') {
                    $needle = mb_strtolower($search);
                    $displayResults = $publishedResults->filter(function ($item) use ($needle) {
                        $name = mb_strtolower((string) ($item['admission']->name ?? ''));
                        $roll = mb_strtolower((string) ($item['enrollment']->roll_no ?? ''));
                        $admNo = mb_strtolower((string) ($item['admission']->admission_no ?? ''));

                        return strpos($name, $needle) !== false
                            || strpos($roll, $needle) !== false
                            || strpos($admNo, $needle) !== false;
                    });
                } else {
                    $displayResults = $publishedResults;
                }

                // Sort result list by student name ascending (A-Z)
                $displayResults = $displayResults->sortBy(function ($item) {
                    $name = mb_strtolower(trim((string) ($item['admission']->name ?? '')));
                    $roll = (string) ($item['enrollment']->roll_no ?? '');
                    return $name . '_' . str_pad($roll, 10, '0', STR_PAD_LEFT);
                })->values();
            }
        }

        return compact(
            'sessions',
            'classes',
            'currentSession',
            'selectedSessionId',
            'selectedClassId',
            'selectedSession',
            'selectedClass',
            'exams',
            'selectedExam',
            'report',
            'topThree',
            'displayResults',
            'search'
        );
    }
}
