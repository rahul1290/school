@extends('layouts.admin')

@section('title', 'Admin - Student Management')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Student Management</h1>
            <p class="text-slate-500 text-sm mt-1">Add, edit, remove students, or perform bulk insert/update via Excel</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.students.export', request()->only(['search', 'academic_session_id', 'school_class_id', 'status'])) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-sm hover:bg-slate-50 transition-all">
                <span>⬇ Export Excel</span>
            </a>
            <a href="{{ route('admin.students.import') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-emerald-700 transition-all">
                <span>📥 Bulk Import (Excel)</span>
            </a>
            <a href="{{ route('admin.students.create') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition-all">
                <span>+ Add Student</span>
            </a>
        </div>
    </div>

    @include('partials.admin_alerts')

    <!-- Search & Filters -->
    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-4 mb-6">
        <form action="{{ route('admin.students.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Name, Adm No, Roll No, Parent Mobile..."
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Academic Session</label>
                <select name="academic_session_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white text-sm">
                    <option value="">All Sessions</option>
                    @foreach($sessions as $sess)
                        <option value="{{ $sess->id }}" {{ (string) request('academic_session_id') === (string) $sess->id ? 'selected' : '' }}>
                            {{ $sess->name }} {{ $sess->is_current ? '(Current)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Class</label>
                <select name="school_class_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white text-sm">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ (string) request('school_class_id') === (string) $cls->id ? 'selected' : '' }}>
                            {{ $cls->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white text-sm">
                    <option value="">All Statuses</option>
                    <option value="Approved" {{ request('status') === 'Approved' ? 'selected' : '' }}>Approved</option>
                    <option value="Pending" {{ request('status') === 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="Rejected" {{ request('status') === 'Rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="w-full bg-indigo-600 text-white font-medium py-2 px-4 rounded-lg hover:bg-indigo-700 transition-colors text-sm">
                    Filter
                </button>
                <a href="{{ route('admin.students.index') }}" class="w-full text-center bg-slate-100 text-slate-700 font-medium py-2 px-4 rounded-lg hover:bg-slate-200 transition-colors text-sm">
                    Clear
                </a>
            </div>
        </form>
    </div>

    <!-- Students Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Student</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Adm / Roll No</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Class & Session</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Parent & Contact</th>
                        <th class="px-5 py-3.5 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($students as $student)
                        @php
                            $selectedSessionId = request('academic_session_id')
                                ? (int) request('academic_session_id')
                                : ($currentSession ? $currentSession->id : null);
                            $enrollment = $selectedSessionId
                                ? $student->enrollments->firstWhere('academic_session_id', $selectedSessionId)
                                : null;
                            if (! $enrollment) {
                                $enrollment = $student->enrollments->sortByDesc('academic_session_id')->first();
                            }
                            $classDisplay = ($enrollment && $enrollment->schoolClass)
                                ? $enrollment->schoolClass->name
                                : $student->class;
                            $sessionDisplay = ($enrollment && $enrollment->academicSession)
                                ? $enrollment->academicSession->name
                                : ($student->academicSession ? $student->academicSession->name : '-');
                            $rollDisplay = ($enrollment && $enrollment->roll_no) ? $enrollment->roll_no : '-';
                            $confirmMessage = $student->marks_count > 0
                                ? "Warning: {$student->name} has {$student->marks_count} exam mark record(s). Removing this student will also delete their marks and enrollment records. Continue?"
                                : "Are you sure you want to remove student {$student->name}?";
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($student->student_photo)
                                        <img src="{{ asset($student->student_photo) }}" alt="{{ $student->name }}"
                                             class="w-10 h-10 rounded-xl object-cover border border-slate-200 flex-shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-700 font-bold flex items-center justify-center flex-shrink-0 border border-indigo-100">
                                            {{ strtoupper(substr($student->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-semibold text-slate-900">{{ $student->name }}</div>
                                        <div class="text-xs text-slate-500">
                                            ID #{{ $student->id }}
                                            @if($student->dob)
                                                &bull; DOB: {{ \Carbon\Carbon::parse($student->dob)->format('d-m-Y') }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-slate-900 font-medium">Adm: {{ $student->admission_no ?: '-' }}</div>
                                <div class="text-xs text-slate-500">Roll: {{ $rollDisplay }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700">
                                    {{ $classDisplay }}
                                </span>
                                <div class="text-xs text-slate-500 mt-1">{{ $sessionDisplay }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-slate-800">{{ $student->father_name ?: ($student->mother_name ?: '-') }}</div>
                                <div class="text-xs text-slate-500">{{ $student->father_mobile ?: ($student->mother_mobile ?: '-') }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($student->status === 'Approved')
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700">Approved</span>
                                @elseif($student->status === 'Pending')
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-700">Pending</span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-rose-100 text-rose-700">Rejected</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.results.studentHistory', ['admission_id' => $student->id]) }}"
                                   class="text-xs font-semibold text-slate-600 hover:text-indigo-700 px-2 py-1 rounded-lg hover:bg-slate-100">
                                    Results
                                </a>
                                <a href="{{ route('admin.students.edit', $student) }}"
                                   class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100">
                                    Edit
                                </a>
                                <form action="{{ route('admin.students.destroy', $student) }}" method="POST" class="inline"
                                      data-confirm="{{ $confirmMessage }}"
                                      onsubmit="return confirm(this.dataset.confirm);">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="text-xs font-semibold text-rose-600 hover:text-rose-800 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100">
                                        Remove
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                No students found matching the selected filters.
                                <div class="mt-3">
                                    <a href="{{ route('admin.students.create') }}" class="text-indigo-600 font-semibold hover:underline">+ Add a Student</a>
                                    <span class="mx-2 text-slate-300">|</span>
                                    <a href="{{ route('admin.students.import') }}" class="text-emerald-600 font-semibold hover:underline">Bulk Import Excel</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->hasPages())
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
                {{ $students->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
