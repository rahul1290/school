<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\MarksEntryService;
use Illuminate\Http\Request;

class AcademicsApiController extends Controller
{
    public function classSubjects(SchoolClass $schoolClass)
    {
        $subjects = $schoolClass->subjects()
            ->where('subjects.status', 'Active')
            ->get(['subjects.id', 'subjects.name', 'subjects.code']);

        return response()->json(['subjects' => $subjects]);
    }

    public function exams(Request $request)
    {
        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'school_class_id' => 'required|exists:school_classes,id',
        ]);

        $exams = Exam::with('examType:id,name,code')
            ->where('academic_session_id', (int) $validated['academic_session_id'])
            ->where('school_class_id', (int) $validated['school_class_id'])
            ->where('status', 'Active')
            ->orderBy('start_date')
            ->orderBy('name')
            ->get(['id', 'name', 'exam_type_id', 'start_date', 'end_date']);

        return response()->json(['exams' => $exams]);
    }

    public function examSubjects(Exam $exam)
    {
        $examSubjects = $exam->examSubjects()
            ->with('subject:id,name,code')
            ->get()
            ->map(function ($es) {
                return [
                    'id' => $es->id,
                    'subject_id' => $es->subject_id,
                    'name' => $es->subject->name,
                    'code' => $es->subject->code,
                    'exam_date' => optional($es->exam_date)->format('Y-m-d'),
                    'max_marks' => $es->max_marks,
                    'pass_marks' => $es->pass_marks,
                    'is_grading_enabled' => $es->is_grading_enabled,
                ];
            });

        return response()->json(['subjects' => $examSubjects]);
    }

    public function marksSheet(Request $request, MarksEntryService $service)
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

        $data = $service->getSheetData($session, $schoolClass, $exam, $subject);

        return response()->json([
            'exam_subject' => $data['examSubject'],
            'is_published' => $data['isPublished'],
            'rows' => $data['rows']->map(function ($row) {
                return [
                    'admission_id' => $row['admission']->id,
                    'roll_no' => $row['enrollment']->display_identifier,
                    'student_name' => $row['admission']->name,
                    'max_marks' => $row['max_marks'],
                    'obtained_marks' => $row['obtained_marks'],
                    'attendance_status' => $row['attendance_status'],
                    'grade' => $row['grade'],
                    'remarks' => $row['remarks'],
                    'status' => $row['status'],
                ];
            }),
        ]);
    }
}
