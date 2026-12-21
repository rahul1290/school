<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Services\FacultyService;
use Illuminate\Http\Request;

class FacultyController extends Controller
{
    /** @var FacultyService */
    protected $facultyService;

    public function __construct(FacultyService $facultyService)
    {
        $this->facultyService = $facultyService;
    }

    public function publicIndex()
    {
        return response()->json([
            'data' => $this->facultyService->getPublicFaculties(),
        ]);
    }

    public function index()
    {
        return response()->json([
            'data' => Faculty::ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->facultyService->validationRules());
        $faculty = $this->facultyService->create($validated, $request->file('photo'));

        return response()->json(['data' => $faculty], 201);
    }

    public function show(Faculty $faculty)
    {
        return response()->json(['data' => $faculty]);
    }

    public function update(Request $request, Faculty $faculty)
    {
        $validated = $request->validate($this->facultyService->validationRules());
        $faculty = $this->facultyService->update($faculty, $validated, $request->file('photo'));

        return response()->json(['data' => $faculty]);
    }

    public function destroy(Faculty $faculty)
    {
        $this->facultyService->delete($faculty);

        return response()->json(['message' => 'Faculty member removed successfully.']);
    }
}
