<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Services\ExamService;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    protected ExamService $examService;

    public function __construct(ExamService $examService)
    {
        $this->examService = $examService;
    }

    public function index(Request $request)
    {
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('name')->get();
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        $examTypes = ExamType::where('status', 'Active')->orderBy('sort_order')->get();

        $query = Exam::with(['academicSession', 'schoolClass', 'examType'])
            ->withCount(['examSubjects', 'marks']);

        if ($request->filled('academic_session_id')) {
            $query->where('academic_session_id', (int) $request->input('academic_session_id'));
        }
        if ($request->filled('school_class_id')) {
            $query->where('school_class_id', (int) $request->input('school_class_id'));
        }
        if ($request->filled('exam_type_id')) {
            $query->where('exam_type_id', (int) $request->input('exam_type_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('examType', fn ($eq) => $eq->where('name', 'like', "%{$search}%"));
            });
        }

        $exams = $query->orderByDesc('academic_session_id')
            ->orderBy('school_class_id')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.exams.index', compact('exams', 'sessions', 'classes', 'examTypes'));
    }

    public function create()
    {
        $sessions = AcademicSession::where('is_active', true)->orderByDesc('is_current')->orderByDesc('name')->get();
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        $examTypes = ExamType::where('status', 'Active')->orderBy('sort_order')->get();

        return view('admin.exams.create', compact('sessions', 'classes', 'examTypes'));
    }

    public function store(Request $request)
    {
        $creationMode = $request->input('creation_mode', 'single');

        if ($creationMode === 'bulk') {
            $validated = $request->validate([
                'academic_session_id' => 'required|exists:academic_sessions,id',
                'school_class_id' => 'required|exists:school_classes,id',
                'exam_type_ids' => 'required|array|min:1',
                'exam_type_ids.*' => 'integer|exists:exam_types,id',
                'skip_existing' => 'nullable|boolean',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'description' => 'nullable|string|max:2000',
                'status' => 'required|in:Active,Inactive',
                'subjects' => 'required|array|min:1',
                'subjects.*.subject_id' => 'required|integer|exists:subjects,id',
                'subjects.*.exam_date' => 'nullable|date',
                'subjects.*.max_marks' => 'required|numeric|min:1|max:1000',
                'subjects.*.pass_marks' => 'nullable|numeric|min:0|max:1000',
                'subjects.*.is_grading_enabled' => 'nullable|boolean',
            ]);

            $result = $this->examService->createForMultipleExamTypes($validated);
            $createdNames = collect($result['created'])->pluck('name')->implode(', ');
            $message = 'Created ' . count($result['created']) . " examination(s): {$createdNames}.";
            if (! empty($result['skipped'])) {
                $message .= ' Skipped existing: ' . implode(', ', $result['skipped']) . '.';
            }

            return redirect()->route('admin.exams.index', [
                'academic_session_id' => $validated['academic_session_id'],
                'school_class_id' => $validated['school_class_id'],
            ])->with('success', $message);
        }

        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'school_class_id' => 'required|exists:school_classes,id',
            'exam_type_id' => 'required|exists:exam_types,id',
            'name' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'description' => 'nullable|string|max:2000',
            'status' => 'required|in:Active,Inactive',
            'subjects' => 'required|array|min:1',
            'subjects.*.subject_id' => 'required|integer|exists:subjects,id',
            'subjects.*.exam_date' => 'nullable|date',
            'subjects.*.max_marks' => 'required|numeric|min:1|max:1000',
            'subjects.*.pass_marks' => 'nullable|numeric|min:0|max:1000',
            'subjects.*.is_grading_enabled' => 'nullable|boolean',
        ]);

        $exam = $this->examService->create($validated);

        return redirect()->route('admin.exams.show', $exam)
            ->with('success', 'Examination configured successfully.');
    }

    public function show(Exam $exam)
    {
        $exam->load(['academicSession', 'schoolClass', 'examType', 'examSubjects.subject']);

        return view('admin.exams.show', compact('exam'));
    }

    public function edit(Exam $exam)
    {
        $exam->load(['academicSession', 'schoolClass', 'examType', 'examSubjects.subject']);
        $sessions = AcademicSession::where('is_active', true)->orderByDesc('is_current')->orderByDesc('name')->get();
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        $examTypes = ExamType::where('status', 'Active')->orderBy('sort_order')->get();

        return view('admin.exams.edit', compact('exam', 'sessions', 'classes', 'examTypes'));
    }

    public function update(Request $request, Exam $exam)
    {
        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'school_class_id' => 'required|exists:school_classes,id',
            'exam_type_id' => 'required|exists:exam_types,id',
            'name' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'description' => 'nullable|string|max:2000',
            'status' => 'required|in:Active,Inactive',
            'subjects' => 'required|array|min:1',
            'subjects.*.subject_id' => 'required|integer|exists:subjects,id',
            'subjects.*.exam_date' => 'nullable|date',
            'subjects.*.max_marks' => 'required|numeric|min:1|max:1000',
            'subjects.*.pass_marks' => 'nullable|numeric|min:0|max:1000',
            'subjects.*.is_grading_enabled' => 'nullable|boolean',
        ]);

        $this->examService->update($exam, $validated);

        return redirect()->route('admin.exams.show', $exam)
            ->with('success', 'Examination configuration updated successfully.');
    }

    public function destroy(Exam $exam)
    {
        $this->examService->delete($exam);

        return redirect()->route('admin.exams.index')
            ->with('success', 'Examination deleted successfully.');
    }
}
