@extends('layouts.admin')

@section('title', 'Admin - Job Applications')

@section('content')
<div>
    @include('admin.vacancies._tabs')

    <!-- Filters -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 mb-6">
        <form method="GET" action="{{ route('admin.vacancies.applications.index') }}" class="flex flex-wrap items-center gap-3">
            <select name="vacancy_id" onchange="this.form.submit()"
                    class="px-3.5 py-2 border border-slate-300 rounded-xl text-sm bg-white">
                <option value="">All Positions</option>
                @foreach($vacancies as $vac)
                    <option value="{{ $vac->id }}" {{ $selectedVacancyId === $vac->id ? 'selected' : '' }}>
                        {{ $vac->title }}
                    </option>
                @endforeach
            </select>

            <select name="status" onchange="this.form.submit()"
                    class="px-3.5 py-2 border border-slate-300 rounded-xl text-sm bg-white">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" {{ $selectedStatus === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>

            @if($selectedVacancyId || $selectedStatus)
                <a href="{{ route('admin.vacancies.applications.index') }}"
                   class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
                    Reset Filters
                </a>
            @endif
        </form>
    </div>

    <!-- Applications List -->
    <div class="space-y-4">
        @forelse($applications as $app)
            @php
                $badgeClasses = [
                    'New' => 'bg-blue-100 text-blue-800',
                    'Shortlisted' => 'bg-amber-100 text-amber-800',
                    'Interview Scheduled' => 'bg-indigo-100 text-indigo-800',
                    'Selected' => 'bg-emerald-100 text-emerald-800',
                    'Rejected' => 'bg-rose-100 text-rose-800',
                ];
            @endphp
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                    <div class="space-y-1.5 flex-1">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h3 class="text-lg font-extrabold text-slate-900 font-['Outfit']">{{ $app->applicant_name }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $badgeClasses[$app->status] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $app->status }}
                            </span>
                            <span class="text-xs text-slate-400">
                                Applied {{ $app->created_at ? $app->created_at->format('d M Y, h:i A') : '' }}
                            </span>
                        </div>

                        <p class="text-sm font-semibold text-indigo-700">
                            Applied Position: {{ $app->applied_position }}
                        </p>

                        <div class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-600 pt-1">
                            <span>📞 <strong>Phone:</strong> {{ $app->phone }}</span>
                            @if($app->email)
                                <span>✉️ <strong>Email:</strong> {{ $app->email }}</span>
                            @endif
                            <span>🎓 <strong>Qualification:</strong> {{ $app->qualification }}</span>
                            @if($app->experience_years)
                                <span>💼 <strong>Experience:</strong> {{ $app->experience_years }}</span>
                            @endif
                        </div>

                        @if($app->current_address)
                            <p class="text-xs text-slate-600">📍 <strong>Address:</strong> {{ $app->current_address }}</p>
                        @endif

                        @if($app->cover_note)
                            <div class="mt-2 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
                                {{ $app->cover_note }}
                            </div>
                        @endif
                    </div>

                    <div class="lg:w-80 flex-shrink-0 bg-slate-50 rounded-xl border border-slate-200 p-4 space-y-3">
                        <form action="{{ route('admin.vacancies.applications.update', $app) }}" method="POST"
                              data-loader-text="Updating status..."
                              class="space-y-2.5">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Review Status</label>
                                <select name="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs bg-white">
                                    @foreach($statuses as $st)
                                        <option value="{{ $st }}" {{ $app->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Admin Remarks</label>
                                <input type="text" name="admin_remarks" value="{{ $app->admin_remarks }}"
                                       placeholder="Interview note or remark..."
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs bg-white">
                            </div>
                            <button type="submit"
                                    class="w-full px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition">
                                Update Status
                            </button>
                        </form>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200">
                            @if($app->resume_path)
                                <a href="{{ route('admin.vacancies.applications.resume', $app) }}"
                                   class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">
                                    ⬇ Download Resume
                                </a>
                            @else
                                <span class="text-[11px] text-slate-400 italic">No resume uploaded</span>
                            @endif

                            <form action="{{ route('admin.vacancies.applications.destroy', $app) }}" method="POST"
                                  data-loader-text="Deleting application..."
                                  onsubmit="return confirm('Delete application from {{ addslashes($app->applicant_name) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3 py-1.5 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg text-xs font-semibold">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-10 text-center text-slate-500 text-sm">
                No job applications received yet.
            </div>
        @endforelse
    </div>
</div>
@endsection
