<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacilityAccordion;
use App\Services\FacilitiesService;
use Illuminate\Http\Request;

class FacilitiesController extends Controller
{
    /** @var FacilitiesService */
    protected $facilitiesService;

    public function __construct(FacilitiesService $facilitiesService)
    {
        $this->facilitiesService = $facilitiesService;
    }

    public function index()
    {
        $accordions = FacilityAccordion::ordered()->get();

        return view('admin.facilities.index', compact('accordions'));
    }

    public function create()
    {
        $accordion = new FacilityAccordion([
            'is_active' => true,
            'display_order' => ((int) FacilityAccordion::max('display_order')) + 1,
            'bullet_points' => [],
        ]);

        return view('admin.facilities.form', compact('accordion'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->facilitiesService->validationRules());
        $validated['is_active'] = $request->boolean('is_active');

        $this->facilitiesService->create($validated, $request->file('image'));

        return redirect()->route('admin.ourFacilities.index')
            ->with('success', 'Facility section created successfully.');
    }

    public function edit(FacilityAccordion $facilityAccordion)
    {
        return view('admin.facilities.form', ['accordion' => $facilityAccordion]);
    }

    public function update(Request $request, FacilityAccordion $facilityAccordion)
    {
        $validated = $request->validate($this->facilitiesService->validationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $validated['remove_image'] = $request->boolean('remove_image');

        $this->facilitiesService->update($facilityAccordion, $validated, $request->file('image'));

        return redirect()->route('admin.ourFacilities.index')
            ->with('success', 'Facility section updated successfully.');
    }

    public function destroy(FacilityAccordion $facilityAccordion)
    {
        $this->facilitiesService->delete($facilityAccordion);

        return redirect()->route('admin.ourFacilities.index')
            ->with('success', 'Facility section deleted successfully.');
    }
}
