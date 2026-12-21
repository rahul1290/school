<?php

namespace App\Http\Controllers;

use App\Services\FacultyService;

class PublicFacultyController extends Controller
{
    /** @var FacultyService */
    protected $facultyService;

    public function __construct(FacultyService $facultyService)
    {
        $this->facultyService = $facultyService;
    }

    public function index()
    {
        $initialFaculties = $this->facultyService->getPublicFaculties();
        $apiUrl = route('api.v1.faculties.public.index');

        return view('faculties', compact('initialFaculties', 'apiUrl'));
    }
}
