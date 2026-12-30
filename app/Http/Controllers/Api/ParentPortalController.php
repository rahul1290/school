<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\Exam;
use App\Models\ParentAccount;
use App\Models\StudentMark;
use App\Services\AcademicsService;
use App\Services\FacilitiesService;
use App\Services\FacultyService;
use App\Services\ParentPortalService;
use App\Services\ResultService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class ParentPortalController extends Controller
{
    /** @var ParentPortalService */
    protected $parentService;

    /** @var ResultService */
    protected $resultService;

    /** @var AcademicsService */
    protected $academicsService;

    /** @var FacultyService */
    protected $facultyService;

    /** @var FacilitiesService */
    protected $facilitiesService;

    public function __construct(
        ParentPortalService $parentService,
        ResultService $resultService,
        AcademicsService $academicsService,
        FacultyService $facultyService,
        FacilitiesService $facilitiesService
    ) {
        $this->parentService = $parentService;
        $this->resultService = $resultService;
        $this->academicsService = $academicsService;
        $this->facultyService = $facultyService;
        $this->facilitiesService = $facilitiesService;
    }

    public function childOverview(Request $request, Admission $admission)
    {
        $this->authorizeChild($request, $admission);

        return response()->json([
            'data' => $this->parentService->getChildOverview($admission),
        ]);
    }

    public function childProgress(Request $request, Admission $admission)
    {
        $this->authorizeChild($request, $admission);

        return response()->json([
            'data' => $this->parentService->getChildProgress($admission),
        ]);
    }

    public function marksheet(Request $request, Admission $admission, Exam $exam)
    {
        $this->authorizeChild($request, $admission);
        $this->ensurePublishedExamMarks($admission, $exam);

        $mode = $request->input('mode', 'consolidated') === 'single' ? 'single' : 'consolidated';
        $session = $exam->academicSession ?: AcademicSession::findOrFail($exam->academic_session_id);

        $marksheet = $this->resultService->getConsolidatedSessionMarksheet(
            $admission,
            $session,
            true,
            $mode === 'single' ? $exam : null
        );

        $columns = [];
        foreach ($marksheet['columns'] as $idx => $col) {
            $tot = $marksheet['columnTotals'][$idx] ?? [];
            $columns[] = [
                'label' => $col['label'],
                'exam_id' => $col['exam'] ? $col['exam']->id : null,
                'configured_max' => $tot['configured_max'] ?? 0,
                'evaluated_max' => $tot['evaluated_max'] ?? 0,
                'obtained_total' => $tot['obtained_total'] ?? 0,
                'has_marks' => (bool) ($tot['has_marks'] ?? false),
                'percentage' => $tot['percentage'] ?? null,
                'grade' => $tot['grade'] ?? null,
            ];
        }

        $subjects = [];
        foreach ($marksheet['subjectRows'] as $row) {
            $cells = [];
            foreach ($row['cells'] as $cell) {
                $cells[] = [
                    'max_marks' => $cell['max_marks'],
                    'obtained_display' => $cell['obtained_display'],
                    'is_failed' => (bool) $cell['is_failed'],
                ];
            }
            $subjects[] = [
                'subject_name' => $row['subject'] ? $row['subject']->name : 'Subject',
                'cells' => $cells,
            ];
        }

        return response()->json([
            'data' => [
                'student' => $this->parentService->formatStudentCard($admission),
                'session_name' => $session->name,
                'class_name' => $marksheet['schoolClass'] ? $marksheet['schoolClass']->name : $admission->class,
                'roll_no' => $marksheet['enrollment'] ? $marksheet['enrollment']->roll_no : null,
                'mode' => $mode,
                'columns' => $columns,
                'subjects' => $subjects,
                'pdf_download_url' => URL::temporarySignedRoute(
                    'api.v1.parent.signedMarksheetPdf',
                    now()->addMinutes(30),
                    [
                        'admission' => $admission->id,
                        'exam' => $exam->id,
                        'mode' => $mode,
                    ]
                ),
            ],
        ]);
    }

    public function marksheetPdf(Request $request, Admission $admission, Exam $exam)
    {
        $this->authorizeChild($request, $admission);
        return $this->renderMarksheetPdfResponse($request, $admission, $exam);
    }

    public function signedMarksheetPdf(Request $request, Admission $admission, Exam $exam)
    {
        return $this->renderMarksheetPdfResponse($request, $admission, $exam);
    }

    protected function renderMarksheetPdfResponse(Request $request, Admission $admission, Exam $exam)
    {
        $this->ensurePublishedExamMarks($admission, $exam);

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

    public function schoolHub()
    {
        $academics = $this->academicsService->getPublicPayload();

        return response()->json([
            'data' => [
                'school' => [
                    'name' => 'Gyanoday Vidya Niketan',
                    'location' => 'Deorbija, Bemetara (C.G.)',
                    'website_url' => url('/'),
                    'logo_url' => asset('images/logo.png'),
                ],
                'calendars' => $academics['calendars'] ?? [],
                'academics' => $academics['accordions'] ?? [],
                'facilities' => $this->facilitiesService->getPublicFacilities(),
                'faculties' => $this->facultyService->getPublicFaculties(),
            ],
        ]);
    }

    protected function authorizeChild(Request $request, Admission $admission): void
    {
        /** @var ParentAccount $parent */
        $parent = $request->user();

        if (! $this->parentService->parentOwnsStudent($parent, $admission)) {
            abort(403, 'You are not authorized to view this student record.');
        }
    }

    protected function ensurePublishedExamMarks(Admission $admission, Exam $exam): void
    {
        $hasPublished = StudentMark::where('admission_id', $admission->id)
            ->where('exam_id', $exam->id)
            ->where('status', 'Published')
            ->exists();

        if (! $hasPublished) {
            abort(404, 'No published marksheet found for this examination.');
        }
    }
}
