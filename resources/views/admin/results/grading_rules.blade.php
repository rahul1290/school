@extends('layouts.admin')

@section('title', 'Admin - Grading Rules')

@section('content')
<div x-data="{ editingId: null, form: { grade: '', min_percentage: '', max_percentage: '', grade_point: '', description: '', is_passing: true, is_active: true } }">
    <div class="mb-6">
        <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Results &amp; Reports</h1>
        <p class="text-slate-500 text-sm mt-1">Configure percentage grading bands and passing thresholds</p>
    </div>

    @include('admin.results._tabs')
    @include('partials.admin_alerts')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6 h-fit">
            <h2 class="text-lg font-bold text-slate-800 font-['Outfit'] mb-4" x-text="editingId ? 'Edit Grading Rule' : 'Add Grading Rule'">Add Grading Rule</h2>

            <form :action="editingId ? '{{ url('/admin/grading-rules') }}/' + editingId : '{{ route('admin.grading-rules.store') }}'" method="POST" class="space-y-4">
                @csrf
                <template x-if="editingId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Grade Label <span class="text-red-500">*</span></label>
                    <input type="text" name="grade" x-model="form.grade" required placeholder="e.g. A+, A, B+"
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Min % *</label>
                        <input type="number" step="0.01" min="0" max="100" name="min_percentage" x-model="form.min_percentage" required
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Max % *</label>
                        <input type="number" step="0.01" min="0" max="100" name="max_percentage" x-model="form.max_percentage" required
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Grade Point (Opt)</label>
                        <input type="number" step="0.01" min="0" max="100" name="grade_point" x-model="form.grade_point"
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Description</label>
                        <input type="text" name="description" x-model="form.description" placeholder="e.g. Excellent"
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm">
                    </div>
                </div>

                <div class="flex flex-col gap-2 pt-1">
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_passing" value="0">
                        <input type="checkbox" name="is_passing" value="1" x-model="form.is_passing" class="h-4 w-4 text-indigo-600 rounded border-slate-300">
                        <span>Counts as Passing Grade</span>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="h-4 w-4 text-indigo-600 rounded border-slate-300">
                        <span>Active</span>
                    </label>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white font-semibold py-2.5 rounded-xl hover:bg-indigo-700 text-sm"
                            x-text="editingId ? 'Update Rule' : 'Add Rule'">Add Rule</button>
                    <button type="button" x-show="editingId"
                            @click="editingId = null; form = { grade: '', min_percentage: '', max_percentage: '', grade_point: '', description: '', is_passing: true, is_active: true }"
                            class="px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl hover:bg-slate-200 text-sm">
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white shadow-sm rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Grade</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Percentage Range</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Point</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Outcome</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($rules as $rule)
                        <tr>
                            <td class="px-6 py-3.5 text-sm font-extrabold text-indigo-700">
                                {{ $rule->grade }}
                                @if($rule->description)
                                    <span class="block text-xs font-normal text-slate-500">{{ $rule->description }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-sm font-mono text-slate-700">{{ $rule->min_percentage }}% – {{ $rule->max_percentage }}%</td>
                            <td class="px-6 py-3.5 text-center text-sm text-slate-700">{{ $rule->grade_point !== null ? $rule->grade_point : '—' }}</td>
                            <td class="px-6 py-3.5 text-xs font-semibold">
                                <span class="px-2 py-0.5 rounded-full {{ $rule->is_passing ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $rule->is_passing ? 'Pass' : 'Fail' }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-xs font-semibold">
                                <span class="px-2 py-0.5 rounded-full {{ $rule->is_active ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $rule->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-right text-sm font-medium space-x-3">
                                <button type="button"
                                        @click="editingId = {{ $rule->id }}; form = { grade: @js($rule->grade), min_percentage: @js($rule->min_percentage), max_percentage: @js($rule->max_percentage), grade_point: @js($rule->grade_point ?? ''), description: @js($rule->description ?? ''), is_passing: {{ $rule->is_passing ? 'true' : 'false' }}, is_active: {{ $rule->is_active ? 'true' : 'false' }} }"
                                        class="text-indigo-600 hover:text-indigo-900 font-semibold">
                                    Edit
                                </button>
                                <form action="{{ route('admin.grading-rules.destroy', $rule) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Delete grade rule {{ addslashes($rule->grade) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900 font-semibold">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-400">No grading rules configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
