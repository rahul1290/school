<?php

namespace App\Http\Controllers;

use App\Services\FacilitiesService;

class PublicFacilitiesController extends Controller
{
    /** @var FacilitiesService */
    protected $facilitiesService;

    public function __construct(FacilitiesService $facilitiesService)
    {
        $this->facilitiesService = $facilitiesService;
    }

    public function index()
    {
        $initialFacilities = $this->facilitiesService->getPublicFacilities();
        $apiUrl = route('api.v1.ourFacilities.public.index');

        return view('our-facilities', compact('initialFacilities', 'apiUrl'));
    }
}
