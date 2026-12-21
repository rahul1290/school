<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicAccordion;
use App\Models\AcademicCalendar;
use App\Models\AcademicSlide;
use App\Services\AcademicsService;
use Illuminate\Http\Request;

class AcademicsController extends Controller
{
    /** @var AcademicsService */
    protected $academicsService;

    public function __construct(AcademicsService $academicsService)
    {
        $this->academicsService = $academicsService;
    }

    /* ======================= PUBLIC READ APIs ======================= */

    public function publicIndex()
    {
        return response()->json([
            'data' => $this->academicsService->getPublicPayload(),
        ]);
    }

    public function publicSlides()
    {
        $payload = $this->academicsService->getPublicPayload();

        return response()->json(['data' => $payload['slides']]);
    }

    public function publicAccordions()
    {
        $payload = $this->academicsService->getPublicPayload();

        return response()->json(['data' => $payload['accordions']]);
    }

    public function publicCalendars()
    {
        $payload = $this->academicsService->getPublicPayload();

        return response()->json(['data' => $payload['calendars']]);
    }

    /* ======================= ADMIN CAROUSEL APIs ======================= */

    public function slidesIndex()
    {
        return response()->json([
            'data' => AcademicSlide::ordered()->get(),
        ]);
    }

    public function slidesStore(Request $request)
    {
        $validated = $request->validate($this->academicsService->slideValidationRules(true));
        $slide = $this->academicsService->createSlide($validated, $request->file('image'));

        return response()->json(['data' => $slide], 201);
    }

    public function slidesShow(AcademicSlide $academicSlide)
    {
        return response()->json(['data' => $academicSlide]);
    }

    public function slidesUpdate(Request $request, AcademicSlide $academicSlide)
    {
        $validated = $request->validate($this->academicsService->slideValidationRules(false));
        $slide = $this->academicsService->updateSlide($academicSlide, $validated, $request->file('image'));

        return response()->json(['data' => $slide]);
    }

    public function slidesDestroy(AcademicSlide $academicSlide)
    {
        $this->academicsService->deleteSlide($academicSlide);

        return response()->json(['message' => 'Academic slide deleted successfully.']);
    }

    /* ======================= ADMIN ACCORDION APIs ======================= */

    public function accordionsIndex()
    {
        return response()->json([
            'data' => AcademicAccordion::ordered()->get(),
        ]);
    }

    public function accordionsStore(Request $request)
    {
        $validated = $request->validate($this->academicsService->accordionValidationRules());
        $accordion = $this->academicsService->createAccordion($validated, $request->file('image'));

        return response()->json(['data' => $accordion], 201);
    }

    public function accordionsShow(AcademicAccordion $academicAccordion)
    {
        return response()->json(['data' => $academicAccordion]);
    }

    public function accordionsUpdate(Request $request, AcademicAccordion $academicAccordion)
    {
        $validated = $request->validate($this->academicsService->accordionValidationRules());
        $accordion = $this->academicsService->updateAccordion($academicAccordion, $validated, $request->file('image'));

        return response()->json(['data' => $accordion]);
    }

    public function accordionsDestroy(AcademicAccordion $academicAccordion)
    {
        $this->academicsService->deleteAccordion($academicAccordion);

        return response()->json(['message' => 'Academic accordion deleted successfully.']);
    }

    /* ======================= ADMIN CALENDAR APIs ======================= */

    public function calendarsIndex()
    {
        return response()->json([
            'data' => AcademicCalendar::ordered()->get(),
        ]);
    }

    public function calendarsStore(Request $request)
    {
        $validated = $request->validate($this->academicsService->calendarValidationRules(true));
        $calendar = $this->academicsService->createCalendar($validated, $request->file('document'));

        return response()->json(['data' => $calendar], 201);
    }

    public function calendarsShow(AcademicCalendar $academicCalendar)
    {
        return response()->json(['data' => $academicCalendar]);
    }

    public function calendarsUpdate(Request $request, AcademicCalendar $academicCalendar)
    {
        $validated = $request->validate($this->academicsService->calendarValidationRules(false));
        $calendar = $this->academicsService->updateCalendar($academicCalendar, $validated, $request->file('document'));

        return response()->json(['data' => $calendar]);
    }

    public function calendarsDestroy(AcademicCalendar $academicCalendar)
    {
        $this->academicsService->deleteCalendar($academicCalendar);

        return response()->json(['message' => 'Academic calendar deleted successfully.']);
    }
}
