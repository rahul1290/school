<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\MarksEntryService;
use Illuminate\Http\Request;

class MarksEntryController extends Controller
{
    protected MarksEntryService $marksEntryService;

    public function __construct(MarksEntryService $marksEntryService)
    {
        $this->marksEntryService = $marksEntryService;
    }

    public function show(Request $request)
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

        $data = $this->marksEntryService->getSheetData($session, $schoolClass, $exam, $subject);

        return response()->json(['data' => $data]);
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
            optional($request->user())->id
        );

        return response()->json(['data' => $result]);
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

        $updated = $this->marksEntryService->reopenMarks($session, $schoolClass, $exam, $subject);

        return response()->json(['updated_count' => $updated]);
    }
}
