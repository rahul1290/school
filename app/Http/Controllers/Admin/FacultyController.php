<?php

namespace App\Http\Controllers\Admin;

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

    public function index(Request $request)
    {
        $faculties = Faculty::ordered()->get();
        $editingFaculty = $request->filled('edit')
            ? Faculty::find((int) $request->input('edit'))
            : null;

        return view('admin.faculties.index', compact('faculties', 'editingFaculty'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->facultyService->validationRules());
        $validated['is_active'] = $request->boolean('is_active');

        $faculty = $this->facultyService->create($validated, $request->file('photo'));

        return redirect()->route('admin.faculties.index')
            ->with('success', "Faculty member '{$faculty->name}' added successfully.");
    }

    public function update(Request $request, Faculty $faculty)
    {
        $validated = $request->validate($this->facultyService->validationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $validated['remove_photo'] = $request->boolean('remove_photo');

        $faculty = $this->facultyService->update($faculty, $validated, $request->file('photo'));

        return redirect()->route('admin.faculties.index')
            ->with('success', "Faculty member '{$faculty->name}' updated successfully.");
    }

    public function destroy(Faculty $faculty)
    {
        $name = $faculty->name;
        $this->facultyService->delete($faculty);

        return redirect()->route('admin.faculties.index')
            ->with('success', "Faculty member '{$name}' removed successfully.");
    }
}
