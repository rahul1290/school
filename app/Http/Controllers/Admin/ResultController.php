<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\StudentMark;
use App\Services\ResultService;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    protected ResultService $resultService;

    public function __construct(ResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    public function index(Request $request)
    {
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('name')->get();
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();

        $selectedSessionId = $request->filled('academic_session_id')
            ? (int) $request->input('academic_session_id')
            : optional(AcademicSession::current())->id;
        $selectedClassId = $request->filled('school_class_id')
            ? (int) $request->input('school_class_id')
            : null;
        $selectedExamId = $request->filled('exam_id')
            ? (int) $request->input('exam_id')
            : null;
        $scope = $request->input('scope', 'published');
        $publishedOnly = $scope !== 'all';
        $search = $request->input('search');

        $exams = collect();
        if ($selectedSessionId && $selectedClassId) {
            $exams = Exam::with('examType')
                ->where('academic_session_id', $selectedSessionId)
                ->where('school_class_id', $selectedClassId)
                ->orderBy('start_date')
                ->orderBy('name')
                ->get();
        }

        $selectedExam = $selectedExamId ? $exams->firstWhere('id', $selectedExamId) : null;
        $selectedSession = $selectedSessionId ? $sessions->firstWhere('id', $selectedSessionId) : null;
        $selectedClass = $selectedClassId ? $classes->firstWhere('id', $selectedClassId) : null;

        $report = null;
        if ($selectedSession && $selectedClass && $selectedExam) {
            $report = $this->resultService->getClassExamResults(
                $selectedSession,
                $selectedClass,
                $selectedExam,
                $publishedOnly,
                $search
            );
        }

        return view('admin.results.index', compact(
            'sessions',
            'classes',
            'exams',
            'selectedSessionId',
            'selectedClassId',
            'selectedExamId',
            'selectedSession',
            'selectedClass',
            'selectedExam',
            'scope',
            'publishedOnly',
            'search',
            'report'
        ));
    }

    public function subjectWise(Request $request)
    {
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('name')->get();
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();

        $selectedSessionId = $request->filled('academic_session_id')
            ? (int) $request->input('academic_session_id')
            : optional(AcademicSession::current())->id;
        $selectedClassId = $request->filled('school_class_id')
            ? (int) $request->input('school_class_id')
            : null;
        $selectedExamId = $request->filled('exam_id')
            ? (int) $request->input('exam_id')
            : null;
        $selectedSubjectId = $request->filled('subject_id')
            ? (int) $request->input('subject_id')
            : null;

        $exams = collect();
        if ($selectedSessionId && $selectedClassId) {
            $exams = Exam::with('examType')
                ->where('academic_session_id', $selectedSessionId)
                ->where('school_class_id', $selectedClassId)
                ->orderBy('name')
                ->get();
        }

        $selectedExam = $selectedExamId ? $exams->firstWhere('id', $selectedExamId) : null;
        $examSubjects = $selectedExam ? $selectedExam->examSubjects()->with('subject')->get() : collect();

        $query = StudentMark::with(['admission', 'enrollment', 'subject', 'exam.examType', 'academicSession', 'schoolClass'])
            ->when($selectedSessionId, fn ($q) => $q->where('academic_session_id', $selectedSessionId))
            ->when($selectedClassId, fn ($q) => $q->where('school_class_id', $selectedClassId))
            ->when($selectedExamId, fn ($q) => $q->where('exam_id', $selectedExamId))
            ->when($selectedSubjectId, fn ($q) => $q->where('subject_id', $selectedSubjectId));

        if ($request->filled('attendance_status')) {
            $query->where('attendance_status', $request->input('attendance_status'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->whereHas('admission', function ($aq) use ($search) {
                $aq->where('name', 'like', "%{$search}%")
                   ->orWhere('admission_no', 'like', "%{$search}%");
            });
        }

        $statsQuery = clone $query;
        $presentMarks = (clone $statsQuery)->where('attendance_status', 'Present')->whereNotNull('obtained_marks');
        $stats = [
            'total_entries' => $statsQuery->count(),
            'present_count' => (clone $statsQuery)->where('attendance_status', 'Present')->count(),
            'absent_count' => (clone $statsQuery)->where('attendance_status', 'Absent')->count(),
            'highest_marks' => $presentMarks->max('obtained_marks'),
            'lowest_marks' => $presentMarks->min('obtained_marks'),
            'average_marks' => $presentMarks->avg('obtained_marks') !== null ? round((float) $presentMarks->avg('obtained_marks'), 2) : null,
        ];

        $marks = $query->orderByDesc('academic_session_id')
            ->orderBy('school_class_id')
            ->orderBy('exam_id')
            ->orderBy('subject_id')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.results.subject_wise', compact(
            'sessions',
            'classes',
            'exams',
            'examSubjects',
            'selectedSessionId',
            'selectedClassId',
            'selectedExamId',
            'selectedSubjectId',
            'marks',
            'stats'
        ));
    }

    public function studentHistory(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $selectedAdmissionId = $request->filled('admission_id') ? (int) $request->input('admission_id') : null;
        $scope = $request->input('scope', 'all');
        $publishedOnly = $scope === 'published';

        $studentsQuery = Admission::whereHas('enrollments')
            ->orWhereHas('marks');

        if ($search !== '') {
            $studentsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('admission_no', 'like', "%{$search}%")
                  ->orWhere('father_mobile', 'like', "%{$search}%");
            });
        }

        $students = $studentsQuery->orderBy('name')->paginate(15)->withQueryString();

        $selectedStudent = $selectedAdmissionId ? Admission::find($selectedAdmissionId) : null;
        $history = $selectedStudent
            ? $this->resultService->getStudentHistory($selectedStudent, $publishedOnly)
            : collect();

        return view('admin.results.student_history', compact(
            'students',
            'search',
            'selectedStudent',
            'history',
            'scope'
        ));
    }

    public function marksheet(Request $request, Admission $admission, Exam $exam)
    {
        $publishedOnly = $request->input('scope', 'published') === 'published';
        $mode = $request->input('mode', 'consolidated');
        $session = $exam->academicSession ?? AcademicSession::findOrFail($exam->academic_session_id);

        $marksheet = $this->resultService->getConsolidatedSessionMarksheet(
            $admission,
            $session,
            $publishedOnly,
            $mode === 'single' ? $exam : null
        );

        return view('admin.results.marksheet', [
            'marksheet' => $marksheet,
            'publishedOnly' => $publishedOnly,
            'mode' => $mode,
            'selectedExam' => $exam,
        ]);
    }

    public function sessionMarksheet(Request $request, Admission $admission, AcademicSession $academicSession)
    {
        $publishedOnly = $request->input('scope', 'published') === 'published';

        $marksheet = $this->resultService->getConsolidatedSessionMarksheet(
            $admission,
            $academicSession,
            $publishedOnly
        );

        return view('admin.results.marksheet', [
            'marksheet' => $marksheet,
            'publishedOnly' => $publishedOnly,
            'mode' => 'consolidated',
            'selectedExam' => null,
        ]);
    }
}
