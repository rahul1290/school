<?php

namespace App\Http\Controllers\Admin;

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
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        $viewMode = $request->input('view', 'table');

        $query = Subject::with(['classes' => function ($q) {
            $q->orderBy('sort_order');
        }]);

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('class_id')) {
            $classId = (int) $request->input('class_id');
            $query->whereHas('classes', function ($q) use ($classId) {
                $q->where('school_classes.id', $classId);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $subjects = $query->orderBy('name')->paginate(12)->withQueryString();

        $classWiseQuery = SchoolClass::where('is_active', true)
            ->orderBy('sort_order')
            ->with(['subjects' => function ($q) use ($request) {
                if ($request->filled('search')) {
                    $search = trim($request->input('search'));
                    $q->where(function ($sq) use ($search) {
                        $sq->where('subjects.name', 'like', "%{$search}%")
                           ->orWhere('subjects.code', 'like', "%{$search}%");
                    });
                }
                if ($request->filled('status')) {
                    $q->where('subjects.status', $request->input('status'));
                }
            }]);

        if ($request->filled('class_id')) {
            $classWiseQuery->where('id', (int) $request->input('class_id'));
        }

        $classWiseSubjects = $classWiseQuery->get();

        return view('admin.subjects.index', compact('subjects', 'classes', 'classWiseSubjects', 'viewMode'));
    }

    public function create()
    {
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        return view('admin.subjects.create', compact('classes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:2000',
            'status' => 'required|in:Active,Inactive',
            'class_ids' => 'required|array|min:1',
            'class_ids.*' => 'integer|exists:school_classes,id',
        ]);

        $this->subjectService->create($validated);

        return redirect()->route('admin.subjects.index')
            ->with('success', 'Subject created and assigned to selected class(es) successfully.');
    }

    public function show(Subject $subject)
    {
        $subject->load([
            'classes' => fn ($q) => $q->orderBy('sort_order'),
            'examSubjects.exam.academicSession',
            'examSubjects.exam.schoolClass',
            'examSubjects.exam.examType',
        ]);

        return view('admin.subjects.show', compact('subject'));
    }

    public function edit(Subject $subject)
    {
        $subject->load('classes');
        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();
        $selectedClassIds = $subject->classes->pluck('id')->all();

        return view('admin.subjects.edit', compact('subject', 'classes', 'selectedClassIds'));
    }

    public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:2000',
            'status' => 'required|in:Active,Inactive',
            'class_ids' => 'required|array|min:1',
            'class_ids.*' => 'integer|exists:school_classes,id',
        ]);

        $this->subjectService->update($subject, $validated);

        return redirect()->route('admin.subjects.index')
            ->with('success', 'Subject updated successfully.');
    }

    public function destroy(Subject $subject)
    {
        $this->subjectService->delete($subject);

        return redirect()->route('admin.subjects.index')
            ->with('success', 'Subject deleted successfully.');
    }

    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'school_class_id' => 'required|integer|exists:school_classes,id',
            'orders' => 'required|array|min:1',
            'orders.*' => 'required|integer|min:0',
        ]);

        $schoolClass = SchoolClass::findOrFail((int) $validated['school_class_id']);
        $this->subjectService->reorderForClass($schoolClass, $validated['orders']);

        $redirectParams = ['view' => 'class_wise'];
        if ($request->filled('filter_class_id')) {
            $redirectParams['class_id'] = (int) $request->input('filter_class_id');
        }

        return redirect()->route('admin.subjects.index', $redirectParams)
            ->with('success', "Subject order updated for {$schoolClass->name}.");
    }
}
