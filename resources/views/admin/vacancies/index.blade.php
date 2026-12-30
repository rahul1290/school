@extends('layouts.admin')

@section('title', 'Admin - Open Vacancies')

@section('content')
<div>
    @include('admin.vacancies._tabs')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Add / Edit Vacancy Form -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">
                {{ $editingVacancy ? 'Edit Vacancy' : 'Post New Vacancy' }}
            </h2>

            <form action="{{ $editingVacancy ? route('admin.vacancies.update', $editingVacancy) : route('admin.vacancies.store') }}"
                  method="POST"
                  data-loader-text="{{ $editingVacancy ? 'Updating vacancy...' : 'Posting vacancy...' }}"
                  class="space-y-4">
                @csrf
                @if($editingVacancy)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Job Title / Position <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required
                           value="{{ old('title', $editingVacancy ? $editingVacancy->title : '') }}"
                           placeholder="e.g. Primary Teacher (PRT) — Science"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Department</label>
                        <input type="text" name="department"
                               value="{{ old('department', $editingVacancy ? $editingVacancy->department : '') }}"
                               placeholder="e.g. Primary School"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Type</label>
                        <select name="employment_type"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm bg-white">
                            @php $curType = old('employment_type', $editingVacancy ? $editingVacancy->employment_type : 'Full Time'); @endphp
                            @foreach(['Full Time', 'Part Time', 'Contract', 'Temporary'] as $type)
                                <option value="{{ $type }}" {{ $curType === $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Required Qualification</label>
                    <input type="text" name="qualification"
                           value="{{ old('qualification', $editingVacancy ? $editingVacancy->qualification : '') }}"
                           placeholder="e.g. Graduate with D.El.Ed. / B.Ed."
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Experience</label>
                        <input type="text" name="experience"
                               value="{{ old('experience', $editingVacancy ? $editingVacancy->experience : '') }}"
                               placeholder="e.g. 1-3 Years"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">No. of Posts</label>
                        <input type="number" min="1" name="positions_count"
                               value="{{ old('positions_count', $editingVacancy ? $editingVacancy->positions_count : 1) }}"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Last Date (Optional)</label>
                        <input type="date" name="last_date"
                               value="{{ old('last_date', $editingVacancy && $editingVacancy->last_date ? $editingVacancy->last_date->format('Y-m-d') : '') }}"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Display Order</label>
                        <input type="number" min="0" name="display_order"
                               value="{{ old('display_order', $editingVacancy ? $editingVacancy->display_order : ($vacancies->count() + 1)) }}"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Job Description</label>
                    <textarea name="description" rows="3"
                              placeholder="Key responsibilities, subjects, or notes..."
                              class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm">{{ old('description', $editingVacancy ? $editingVacancy->description : '') }}</textarea>
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $editingVacancy ? ($editingVacancy->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}
                               class="h-4 w-4 text-indigo-600 border-slate-300 rounded">
                        <span>Active (Open on Contact page)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    @if($editingVacancy)
                        <a href="{{ route('admin.vacancies.index') }}"
                           class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
                            Cancel
                        </a>
                    @endif
                    <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        {{ $editingVacancy ? 'Update Vacancy' : 'Post Vacancy' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Existing Vacancies Table -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900 font-['Outfit']">
                    Configured Vacancies ({{ $vacancies->count() }})
                </h2>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($vacancies as $vacancy)
                    <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 hover:bg-slate-50/70">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-slate-900 text-base font-['Outfit']">{{ $vacancy->title }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $vacancy->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    #{{ $vacancy->display_order }} &bull; {{ $vacancy->is_active ? 'Open' : 'Closed' }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 text-indigo-700">
                                    {{ $vacancy->employment_type }} &bull; {{ $vacancy->positions_count }} Post(s)
                                </span>
                            </div>

                            <p class="text-xs text-slate-600 mt-1">
                                @if($vacancy->department) <strong>Dept:</strong> {{ $vacancy->department }} &bull; @endif
                                @if($vacancy->qualification) <strong>Qual:</strong> {{ $vacancy->qualification }} &bull; @endif
                                @if($vacancy->experience) <strong>Exp:</strong> {{ $vacancy->experience }} @endif
                                @if($vacancy->last_date) &bull; <strong>Last Date:</strong> {{ $vacancy->last_date->format('d M Y') }} @endif
                            </p>

                            @if($vacancy->description)
                                <p class="text-xs text-slate-500 mt-1.5">{{ $vacancy->description }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 flex-shrink-0">
                            <a href="{{ route('admin.vacancies.applications.index', ['vacancy_id' => $vacancy->id]) }}"
                               class="px-3 py-1.5 bg-amber-50 text-amber-800 hover:bg-amber-100 rounded-lg text-xs font-semibold">
                                Applications ({{ $vacancy->applications_count }})
                            </a>
                            <a href="{{ route('admin.vacancies.index', ['edit' => $vacancy->id]) }}"
                               class="px-3 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-semibold">
                                Edit
                            </a>
                            <form action="{{ route('admin.vacancies.destroy', $vacancy) }}" method="POST"
                                  data-loader-text="Deleting vacancy..."
                                  onsubmit="return confirm('Delete vacancy {{ addslashes($vacancy->title) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3 py-1.5 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg text-xs font-semibold">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-slate-500 text-sm">
                        No vacancies posted yet. Create your first vacancy using the form on the left.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
