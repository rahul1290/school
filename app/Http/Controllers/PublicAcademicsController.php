<?php

namespace App\Http\Controllers;

use App\Models\AcademicCalendar;
use App\Services\AcademicsService;

class PublicAcademicsController extends Controller
{
    /** @var AcademicsService */
    protected $academicsService;

    public function __construct(AcademicsService $academicsService)
    {
        $this->academicsService = $academicsService;
    }

    public function index()
    {
        $initialPayload = $this->academicsService->getPublicPayload();
        $apiUrl = route('api.v1.academics.public.index');

        return view('academics', compact('initialPayload', 'apiUrl'));
    }

    public function downloadCalendar(AcademicCalendar $academicCalendar)
    {
        if (! $academicCalendar->is_active || empty($academicCalendar->document_path)) {
            abort(404);
        }

        $fullPath = public_path($academicCalendar->document_path);
        if (! is_file($fullPath)) {
            abort(404);
        }

        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
        $safeTitle = preg_replace('/[^A-Za-z0-9_-]+/', '_', $academicCalendar->title);
        $safeYear = preg_replace('/[^A-Za-z0-9_-]+/', '_', $academicCalendar->academic_year);
        $downloadName = trim($safeTitle . '_' . $safeYear, '_') . ($ext ? '.' . $ext : '');

        return response()->download($fullPath, $downloadName);
    }
}
