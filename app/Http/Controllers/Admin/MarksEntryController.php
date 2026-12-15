<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\MarksEntryService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MarksEntryController extends Controller
{
    protected MarksEntryService $marksEntryService;

    public function __construct(MarksEntryService $marksEntryService)
    {
        $this->marksEntryService = $marksEntryService;
    }

    public function index(Request $request)
    {
        $sessions = AcademicSession::where('is_active', true)->orderByDesc('is_current')->orderByDesc('name')->get();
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
                ->where('status', 'Active')
                ->orderBy('start_date')
                ->orderBy('name')
                ->get();
        }

        $selectedExam = $selectedExamId ? $exams->firstWhere('id', $selectedExamId) : null;
        $examSubjects = $selectedExam
            ? $selectedExam->examSubjects()->with('subject')->get()
            : collect();

        $sheetData = null;
        $loadError = null;

        if ($selectedSessionId && $selectedClassId && $selectedExam && $selectedSubjectId) {
            $session = $sessions->firstWhere('id', $selectedSessionId) ?? AcademicSession::find($selectedSessionId);
            $schoolClass = $classes->firstWhere('id', $selectedClassId) ?? SchoolClass::find($selectedClassId);
            $subject = Subject::find($selectedSubjectId);

            if ($session && $schoolClass && $subject) {
                try {
                    $sheetData = $this->marksEntryService->getSheetData($session, $schoolClass, $selectedExam, $subject);
                } catch (ValidationException $e) {
                    $loadError = collect($e->errors())->flatten()->first();
                }
            }
        }

        return view('admin.marks.index', compact(
            'sessions',
            'classes',
            'exams',
            'examSubjects',
            'selectedSessionId',
            'selectedClassId',
            'selectedExamId',
            'selectedSubjectId',
            'selectedExam',
            'sheetData',
            'loadError'
        ));
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'school_class_id' => 'required|exists:school_classes,id',
            'exam_id' => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
            'action' => 'required|in:draft,publish',
            'entries' => 'required|array|min:1',
            'entries.*.admission_id' => 'required|integer',
            'entries.*.attendance_status' => 'required|in:Present,Absent,Medical,Exempt',
            'entries.*.obtained_marks' => 'nullable',
            'entries.*.remarks' => 'nullable|string|max:255',
        ]);

        $session = AcademicSession::findOrFail((int) $validated['academic_session_id']);
        $schoolClass = SchoolClass::findOrFail((int) $validated['school_class_id']);
        $exam = Exam::findOrFail((int) $validated['exam_id']);
        $subject = Subject::findOrFail((int) $validated['subject_id']);

        $result = $this->marksEntryService->saveBulk(
            $session,
            $schoolClass,
            $exam,
            $subject,
            $validated['entries'],
            $validated['action'],
            auth()->id()
        );

        $message = $result['status'] === 'Published'
            ? "Marks published successfully for {$result['count']} student(s)."
            : "Draft marks saved successfully for {$result['count']} student(s).";

        return redirect()->route('admin.marks.index', [
            'academic_session_id' => $session->id,
            'school_class_id' => $schoolClass->id,
            'exam_id' => $exam->id,
            'subject_id' => $subject->id,
        ])->with('success', $message);
    }

    public function reopen(Request $request)
    {
        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'school_class_id' => 'required|exists:school_classes,id',
            'exam_id' => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $session = AcademicSession::findOrFail((int) $validated['academic_session_id']);
        $schoolClass = SchoolClass::findOrFail((int) $validated['school_class_id']);
        $exam = Exam::findOrFail((int) $validated['exam_id']);
        $subject = Subject::findOrFail((int) $validated['subject_id']);

        $this->marksEntryService->reopenMarks($session, $schoolClass, $exam, $subject);

        return redirect()->route('admin.marks.index', [
            'academic_session_id' => $session->id,
            'school_class_id' => $schoolClass->id,
            'exam_id' => $exam->id,
            'subject_id' => $subject->id,
        ])->with('success', 'Marks reopened as Draft. You can now edit and republish.');
    }
}
