<?php

namespace App\Http\Controllers\Api;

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

    public function classResults(Request $request)
    {
        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'school_class_id' => 'required|exists:school_classes,id',
            'exam_id' => 'required|exists:exams,id',
            'published_only' => 'sometimes|boolean',
            'search' => 'nullable|string|max:100',
        ]);

        $session = AcademicSession::findOrFail((int) $validated['academic_session_id']);
        $schoolClass = SchoolClass::findOrFail((int) $validated['school_class_id']);
        $exam = Exam::findOrFail((int) $validated['exam_id']);

        $report = $this->resultService->getClassExamResults(
            $session,
            $schoolClass,
            $exam,
            (bool) ($validated['published_only'] ?? true),
            $validated['search'] ?? null
        );

        return response()->json(['data' => $report]);
    }

    public function subjectMarks(Request $request)
    {
        $validated = $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $marks = StudentMark::with(['admission:id,name,admission_no', 'enrollment:id,roll_no'])
            ->where('exam_id', (int) $validated['exam_id'])
            ->where('subject_id', (int) $validated['subject_id'])
            ->get();

        return response()->json(['data' => $marks]);
    }

    public function studentMarksheet(Admission $admission, Exam $exam, Request $request)
    {
        $publishedOnly = (bool) $request->input('published_only', true);
        $marksheet = $this->resultService->getStudentMarksheet($admission, $exam, $publishedOnly);

        return response()->json(['data' => $marksheet]);
    }

    public function studentHistory(Admission $admission, Request $request)
    {
        $publishedOnly = (bool) $request->input('published_only', false);
        $history = $this->resultService->getStudentHistory($admission, $publishedOnly);

        return response()->json(['data' => $history]);
    }
}
