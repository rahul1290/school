<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamTypeController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => ExamType::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:exam_types,name',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'allow_multiple' => 'nullable|boolean',
            'status' => 'sometimes|in:Active,Inactive',
        ]);

        $type = ExamType::create([
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ?? null,
            'allow_multiple' => (bool) ($validated['allow_multiple'] ?? false),
            'status' => $validated['status'] ?? 'Active',
            'sort_order' => (ExamType::max('sort_order') ?? 0) + 1,
        ]);

        return response()->json(['data' => $type], 201);
    }

    public function update(Request $request, ExamType $examType)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('exam_types', 'name')->ignore($examType->id)],
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'allow_multiple' => 'nullable|boolean',
            'status' => 'sometimes|in:Active,Inactive',
        ]);

        $examType->update([
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ?? null,
            'allow_multiple' => (bool) ($validated['allow_multiple'] ?? $examType->allow_multiple),
            'status' => $validated['status'] ?? $examType->status,
        ]);

        return response()->json(['data' => $examType]);
    }

    public function destroy(ExamType $examType)
    {
        if ($examType->exams()->exists()) {
            return response()->json([
                'message' => 'Cannot delete exam type with existing examinations.',
            ], 422);
        }

        $examType->delete();

        return response()->json(['message' => 'Exam type deleted successfully.']);
    }
}
