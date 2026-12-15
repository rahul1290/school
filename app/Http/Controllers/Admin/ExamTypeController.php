<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamTypeController extends Controller
{
    public function index(Request $request)
    {
        $query = ExamType::withCount('exams');

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $examTypes = $query->orderBy('sort_order')->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.exam_types.index', compact('examTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:exam_types,name',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'allow_multiple' => 'nullable|boolean',
            'status' => 'required|in:Active,Inactive',
        ]);

        ExamType::create([
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ?? null,
            'allow_multiple' => (bool) ($validated['allow_multiple'] ?? false),
            'is_default' => false,
            'status' => $validated['status'],
            'sort_order' => (ExamType::max('sort_order') ?? 0) + 1,
        ]);

        return redirect()->route('admin.exam-types.index')
            ->with('success', 'Exam type created successfully.');
    }

    public function update(Request $request, ExamType $examType)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('exam_types', 'name')->ignore($examType->id)],
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'allow_multiple' => 'nullable|boolean',
            'status' => 'required|in:Active,Inactive',
        ]);

        $examType->update([
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ?? null,
            'allow_multiple' => (bool) ($validated['allow_multiple'] ?? false),
            'status' => $validated['status'],
        ]);

        return redirect()->route('admin.exam-types.index')
            ->with('success', 'Exam type updated successfully.');
    }

    public function destroy(ExamType $examType)
    {
        if ($examType->exams()->exists()) {
            return redirect()->route('admin.exam-types.index')
                ->withErrors(['exam_type' => 'Cannot delete this exam type because examinations have already been configured for it.']);
        }

        $examType->delete();

        return redirect()->route('admin.exam-types.index')
            ->with('success', 'Exam type deleted successfully.');
    }
}
