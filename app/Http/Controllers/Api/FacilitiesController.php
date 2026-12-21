<?php

namespace App\Http\Controllers\Api;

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

    public function publicIndex()
    {
        return response()->json([
            'data' => $this->facilitiesService->getPublicFacilities(),
        ]);
    }

    public function index()
    {
        return response()->json([
            'data' => FacilityAccordion::ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->facilitiesService->validationRules());
        $item = $this->facilitiesService->create($validated, $request->file('image'));

        return response()->json(['data' => $item], 201);
    }

    public function show(FacilityAccordion $facilityAccordion)
    {
        return response()->json(['data' => $facilityAccordion]);
    }

    public function update(Request $request, FacilityAccordion $facilityAccordion)
    {
        $validated = $request->validate($this->facilitiesService->validationRules());
        $item = $this->facilitiesService->update($facilityAccordion, $validated, $request->file('image'));

        return response()->json(['data' => $item]);
    }

    public function destroy(FacilityAccordion $facilityAccordion)
    {
        $this->facilitiesService->delete($facilityAccordion);

        return response()->json(['message' => 'Facility section deleted successfully.']);
    }
}
