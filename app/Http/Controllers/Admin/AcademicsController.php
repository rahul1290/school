<?php

namespace App\Http\Controllers\Admin;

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

    public function index()
    {
        return redirect()->route('admin.academics.accordions.index');
    }

    /* ======================= CAROUSEL SLIDES ======================= */

    public function slidesIndex(Request $request)
    {
        $slides = AcademicSlide::ordered()->get();
        $editingSlide = $request->filled('edit')
            ? AcademicSlide::find((int) $request->input('edit'))
            : null;

        return view('admin.academics.slides', compact('slides', 'editingSlide'));
    }

    public function storeSlide(Request $request)
    {
        $validated = $request->validate($this->academicsService->slideValidationRules(true));
        $validated['is_active'] = $request->boolean('is_active');

        $this->academicsService->createSlide($validated, $request->file('image'));

        return redirect()->route('admin.academics.slides.index')
            ->with('success', 'Carousel slide added successfully.');
    }

    public function updateSlide(Request $request, AcademicSlide $academicSlide)
    {
        $validated = $request->validate($this->academicsService->slideValidationRules(false));
        $validated['is_active'] = $request->boolean('is_active');

        $this->academicsService->updateSlide($academicSlide, $validated, $request->file('image'));

        return redirect()->route('admin.academics.slides.index')
            ->with('success', 'Carousel slide updated successfully.');
    }

    public function destroySlide(AcademicSlide $academicSlide)
    {
        $this->academicsService->deleteSlide($academicSlide);

        return redirect()->route('admin.academics.slides.index')
            ->with('success', 'Carousel slide deleted successfully.');
    }

    /* ======================= ACCORDIONS ======================= */

    public function accordionsIndex()
    {
        $accordions = AcademicAccordion::ordered()->get();

        return view('admin.academics.accordions', compact('accordions'));
    }

    public function createAccordion()
    {
        $accordion = new AcademicAccordion([
            'is_active' => true,
            'display_order' => ((int) AcademicAccordion::max('display_order')) + 1,
            'bullet_points' => [],
        ]);

        return view('admin.academics.accordion_form', compact('accordion'));
    }

    public function storeAccordion(Request $request)
    {
        $validated = $request->validate($this->academicsService->accordionValidationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_calendar_section'] = $request->boolean('is_calendar_section');

        $this->academicsService->createAccordion($validated, $request->file('image'));

        return redirect()->route('admin.academics.accordions.index')
            ->with('success', 'Academic accordion item created successfully.');
    }

    public function editAccordion(AcademicAccordion $academicAccordion)
    {
        return view('admin.academics.accordion_form', ['accordion' => $academicAccordion]);
    }

    public function updateAccordion(Request $request, AcademicAccordion $academicAccordion)
    {
        $validated = $request->validate($this->academicsService->accordionValidationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_calendar_section'] = $request->boolean('is_calendar_section');
        $validated['remove_image'] = $request->boolean('remove_image');

        $this->academicsService->updateAccordion($academicAccordion, $validated, $request->file('image'));

        return redirect()->route('admin.academics.accordions.index')
            ->with('success', 'Academic accordion item updated successfully.');
    }

    public function destroyAccordion(AcademicAccordion $academicAccordion)
    {
        $this->academicsService->deleteAccordion($academicAccordion);

        return redirect()->route('admin.academics.accordions.index')
            ->with('success', 'Academic accordion item deleted successfully.');
    }

    /* ======================= ACADEMIC CALENDARS ======================= */

    public function calendarsIndex(Request $request)
    {
        $calendars = AcademicCalendar::ordered()->get();
        $editingCalendar = $request->filled('edit')
            ? AcademicCalendar::find((int) $request->input('edit'))
            : null;

        return view('admin.academics.calendars', compact('calendars', 'editingCalendar'));
    }

    public function storeCalendar(Request $request)
    {
        $validated = $request->validate($this->academicsService->calendarValidationRules(true));
        $validated['is_active'] = $request->boolean('is_active');

        $this->academicsService->createCalendar($validated, $request->file('document'));

        return redirect()->route('admin.academics.calendars.index')
            ->with('success', 'Academic calendar added successfully.');
    }

    public function updateCalendar(Request $request, AcademicCalendar $academicCalendar)
    {
        $validated = $request->validate($this->academicsService->calendarValidationRules(false));
        $validated['is_active'] = $request->boolean('is_active');

        $this->academicsService->updateCalendar($academicCalendar, $validated, $request->file('document'));

        return redirect()->route('admin.academics.calendars.index')
            ->with('success', 'Academic calendar updated successfully.');
    }

    public function destroyCalendar(AcademicCalendar $academicCalendar)
    {
        $this->academicsService->deleteCalendar($academicCalendar);

        return redirect()->route('admin.academics.calendars.index')
            ->with('success', 'Academic calendar deleted successfully.');
    }
}
