<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradingRule;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GradingRuleController extends Controller
{
    public function index()
    {
        $rules = GradingRule::orderByDesc('min_percentage')->orderBy('sort_order')->get();
        return view('admin.results.grading_rules', compact('rules'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateRule($request);
        $validated['sort_order'] = (GradingRule::max('sort_order') ?? 0) + 1;

        GradingRule::create($validated);

        return redirect()->route('admin.grading-rules.index')
            ->with('success', 'Grading rule added successfully.');
    }

    public function update(Request $request, GradingRule $gradingRule)
    {
        $validated = $this->validateRule($request, $gradingRule->id);
        $gradingRule->update($validated);

        return redirect()->route('admin.grading-rules.index')
            ->with('success', 'Grading rule updated successfully.');
    }

    public function destroy(GradingRule $gradingRule)
    {
        $gradingRule->delete();

        return redirect()->route('admin.grading-rules.index')
            ->with('success', 'Grading rule deleted successfully.');
    }

    protected function validateRule(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'grade' => 'required|string|max:20',
            'min_percentage' => 'required|numeric|min:0|max:100',
            'max_percentage' => 'required|numeric|min:0|max:100|gte:min_percentage',
            'grade_point' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string|max:255',
            'is_passing' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $isActive = (bool) ($validated['is_active'] ?? false);
        $min = (float) $validated['min_percentage'];
        $max = (float) $validated['max_percentage'];

        if ($isActive) {
            $overlap = GradingRule::where('is_active', true)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('min_percentage', '<=', $max)
                ->where('max_percentage', '>=', $min)
                ->first();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'min_percentage' => "Percentage range ({$min}% - {$max}%) overlaps with active grade '{$overlap->grade}' ({$overlap->min_percentage}% - {$overlap->max_percentage}%).",
                ]);
            }
        }

        return [
            'grade' => trim($validated['grade']),
            'min_percentage' => round($min, 2),
            'max_percentage' => round($max, 2),
            'grade_point' => isset($validated['grade_point']) && $validated['grade_point'] !== '' ? round((float) $validated['grade_point'], 2) : null,
            'description' => $validated['description'] ?? null,
            'is_passing' => (bool) ($validated['is_passing'] ?? false),
            'is_active' => $isActive,
        ];
    }
}
