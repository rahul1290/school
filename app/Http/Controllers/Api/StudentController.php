<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Admission;
use App\Services\StudentService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    /** @var StudentService */
    protected $studentService;

    public function __construct(StudentService $studentService)
    {
        $this->studentService = $studentService;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'academic_session_id', 'school_class_id', 'status']);
        $students = $this->studentService->buildListQuery($filters)->paginate(20);

        return response()->json($students);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->studentService->validationRules(null, true));

        $student = $this->studentService->create(
            $validated,
            $request->file('student_photo')
        );

        return response()->json(['data' => $student], 201);
    }

    public function show(Admission $student)
    {
        return response()->json([
            'data' => $student->load(['academicSession', 'enrollments.schoolClass', 'enrollments.academicSession']),
        ]);
    }

    public function update(Request $request, Admission $student)
    {
        $validated = $request->validate($this->studentService->validationRules($student->id, true));

        $student = $this->studentService->update(
            $student,
            $validated,
            $request->file('student_photo')
        );

        return response()->json(['data' => $student]);
    }

    public function destroy(Admission $student)
    {
        $this->studentService->delete($student);

        return response()->json(['message' => 'Student removed successfully.']);
    }

    public function import(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'update_existing' => 'sometimes|boolean',
        ]);

        $session = ! empty($validated['academic_session_id'])
            ? AcademicSession::findOrFail((int) $validated['academic_session_id'])
            : AcademicSession::current();

        if (! $session) {
            return response()->json(['message' => 'No active academic session found.'], 422);
        }

        $summary = $this->studentService->importFromSpreadsheet(
            $request->file('file'),
            $session,
            $request->boolean('update_existing', true)
        );

        return response()->json([
            'message' => 'Bulk student import completed.',
            'data' => $summary,
        ]);
    }
}
