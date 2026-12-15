<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\SubjectService;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    protected SubjectService $subjectService;

    public function __construct(SubjectService $subjectService)
    {
        $this->subjectService = $subjectService;
    }

    public function index(Request $request)
    {
        $query = Subject::with('classes:id,name,code');

        if ($request->filled('class_id')) {
            $classId = (int) $request->input('class_id');
            $query->whereHas('classes', fn ($q) => $q->where('school_classes.id', $classId));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return response()->json($query->orderBy('name')->paginate(20));
    }

    public function byClass(SchoolClass $schoolClass)
    {
        return response()->json([
            'class' => $schoolClass,
            'subjects' => $schoolClass->subjects()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:2000',
            'status' => 'sometimes|in:Active,Inactive',
            'class_ids' => 'required|array|min:1',
            'class_ids.*' => 'integer|exists:school_classes,id',
        ]);

        $subject = $this->subjectService->create($validated);

        return response()->json(['data' => $subject], 201);
    }

    public function show(Subject $subject)
    {
        return response()->json(['data' => $subject->load('classes')]);
    }

    public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:2000',
            'status' => 'sometimes|in:Active,Inactive',
            'class_ids' => 'required|array|min:1',
            'class_ids.*' => 'integer|exists:school_classes,id',
        ]);

        $subject = $this->subjectService->update($subject, $validated);

        return response()->json(['data' => $subject]);
    }

    public function destroy(Subject $subject)
    {
        $this->subjectService->delete($subject);

        return response()->json(['message' => 'Subject deleted successfully.']);
    }
}
