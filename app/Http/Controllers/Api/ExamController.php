<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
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
        $query = Exam::with(['academicSession', 'schoolClass', 'examType', 'examSubjects.subject']);

        if ($request->filled('academic_session_id')) {
            $query->where('academic_session_id', (int) $request->input('academic_session_id'));
        }
        if ($request->filled('school_class_id')) {
            $query->where('school_class_id', (int) $request->input('school_class_id'));
        }
        if ($request->filled('exam_type_id')) {
            $query->where('exam_type_id', (int) $request->input('exam_type_id'));
        }

        return response()->json($query->orderByDesc('id')->paginate(20));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'school_class_id' => 'required|exists:school_classes,id',
            'exam_type_id' => 'required|exists:exam_types,id',
            'name' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'description' => 'nullable|string|max:2000',
            'status' => 'sometimes|in:Active,Inactive',
            'subjects' => 'required|array|min:1',
            'subjects.*.subject_id' => 'required|integer|exists:subjects,id',
            'subjects.*.exam_date' => 'nullable|date',
            'subjects.*.max_marks' => 'required|numeric|min:1|max:1000',
            'subjects.*.pass_marks' => 'nullable|numeric|min:0|max:1000',
            'subjects.*.is_grading_enabled' => 'nullable|boolean',
        ]);

        $exam = $this->examService->create($validated);

        return response()->json(['data' => $exam], 201);
    }

    public function storeBulk(Request $request)
    {
        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'school_class_id' => 'required|exists:school_classes,id',
            'exam_type_ids' => 'required|array|min:1',
            'exam_type_ids.*' => 'integer|exists:exam_types,id',
            'skip_existing' => 'nullable|boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'description' => 'nullable|string|max:2000',
            'status' => 'sometimes|in:Active,Inactive',
            'subjects' => 'required|array|min:1',
            'subjects.*.subject_id' => 'required|integer|exists:subjects,id',
            'subjects.*.exam_date' => 'nullable|date',
            'subjects.*.max_marks' => 'required|numeric|min:1|max:1000',
            'subjects.*.pass_marks' => 'nullable|numeric|min:0|max:1000',
            'subjects.*.is_grading_enabled' => 'nullable|boolean',
        ]);

        $result = $this->examService->createForMultipleExamTypes($validated);

        return response()->json(['data' => $result], 201);
    }

    public function show(Exam $exam)
    {
        return response()->json([
            'data' => $exam->load(['academicSession', 'schoolClass', 'examType', 'examSubjects.subject']),
        ]);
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
            'status' => 'sometimes|in:Active,Inactive',
            'subjects' => 'required|array|min:1',
            'subjects.*.subject_id' => 'required|integer|exists:subjects,id',
            'subjects.*.exam_date' => 'nullable|date',
            'subjects.*.max_marks' => 'required|numeric|min:1|max:1000',
            'subjects.*.pass_marks' => 'nullable|numeric|min:0|max:1000',
            'subjects.*.is_grading_enabled' => 'nullable|boolean',
        ]);

        $exam = $this->examService->update($exam, $validated);

        return response()->json(['data' => $exam]);
    }

    public function destroy(Exam $exam)
    {
        $this->examService->delete($exam);

        return response()->json(['message' => 'Examination deleted successfully.']);
    }
}
