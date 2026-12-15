<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\SchoolClass;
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
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('start_date')->get();
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        $currentSession = AcademicSession::current();

        $filters = $request->only(['search', 'academic_session_id', 'school_class_id', 'status']);
        $students = $this->studentService->buildListQuery($filters)
            ->paginate(20)
            ->withQueryString();

        return view('admin.students.index', compact(
            'students',
            'sessions',
            'classes',
            'currentSession'
        ));
    }

    public function create()
    {
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('start_date')->get();
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        $currentSession = AcademicSession::current();

        return view('admin.students.create', compact('sessions', 'classes', 'currentSession'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->studentService->validationRules());

        $student = $this->studentService->create(
            $validated,
            $request->file('student_photo')
        );

        return redirect()->route('admin.students.index')
            ->with('success', "Student '{$student->name}' added successfully.");
    }

    public function edit(Admission $student)
    {
        $student->load(['enrollments.schoolClass', 'enrollments.academicSession']);
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('start_date')->get();
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        $currentSession = AcademicSession::current();

        $activeEnrollment = $currentSession
            ? $student->enrollments->firstWhere('academic_session_id', $currentSession->id)
            : $student->enrollments->sortByDesc('academic_session_id')->first();

        return view('admin.students.edit', compact(
            'student',
            'sessions',
            'classes',
            'currentSession',
            'activeEnrollment'
        ));
    }

    public function update(Request $request, Admission $student)
    {
        $validated = $request->validate($this->studentService->validationRules($student->id));

        $student = $this->studentService->update(
            $student,
            $validated,
            $request->file('student_photo')
        );

        return redirect()->route('admin.students.index')
            ->with('success', "Student '{$student->name}' updated successfully.");
    }

    public function destroy(Admission $student)
    {
        $name = $student->name;
        $this->studentService->delete($student);

        return redirect()->route('admin.students.index')
            ->with('success', "Student '{$name}' has been removed.");
    }

    public function importForm()
    {
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('start_date')->get();
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        $currentSession = AcademicSession::current();
        $columns = $this->studentService->getSpreadsheetColumns();

        return view('admin.students.import', compact('sessions', 'classes', 'currentSession', 'columns'));
    }

    public function import(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
            'academic_session_id' => 'required|integer|exists:academic_sessions,id',
            'update_existing' => 'sometimes|boolean',
        ]);

        $session = AcademicSession::findOrFail((int) $validated['academic_session_id']);
        $updateExisting = $request->boolean('update_existing', true);

        $summary = $this->studentService->importFromSpreadsheet(
            $request->file('file'),
            $session,
            $updateExisting
        );

        $msg = "Bulk import completed: {$summary['inserted']} inserted, {$summary['updated']} updated"
            . ($summary['skipped'] > 0 ? ", {$summary['skipped']} skipped" : '') . '.';

        return redirect()->route('admin.students.index', ['academic_session_id' => $session->id])
            ->with('success', $msg);
    }

    public function downloadTemplate()
    {
        $session = AcademicSession::current();
        $spreadsheet = $this->studentService->buildSpreadsheet(null, $session);
        $tempPath = $this->studentService->writeTempXlsx($spreadsheet);

        return response()->download($tempPath, 'students_import_template.xlsx')->deleteFileAfterSend(true);
    }

    public function export(Request $request)
    {
        $filters = $request->only(['search', 'academic_session_id', 'school_class_id', 'status']);
        $session = ! empty($filters['academic_session_id'])
            ? AcademicSession::find((int) $filters['academic_session_id'])
            : AcademicSession::current();

        $students = $this->studentService->buildListQuery($filters)->get();
        $spreadsheet = $this->studentService->buildSpreadsheet($students, $session);
        $tempPath = $this->studentService->writeTempXlsx($spreadsheet);

        $filename = 'students_' . date('Ymd_His') . '.xlsx';

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }
}
