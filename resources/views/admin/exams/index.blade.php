@extends('layouts.admin')

@section('title', 'Admin - Exam Management')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Exam Management</h1>
            <p class="text-slate-500 text-sm mt-1">Configure session-wise and class-wise examinations, dates, and subject max marks</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.exams.create', ['mode' => 'bulk']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-indigo-200 text-indigo-700 text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-50 transition-all">
                <span>+ Create All Exam Types for Class</span>
            </a>
            <a href="{{ route('admin.exams.create') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition-all">
                <span>+ Create Examination</span>
            </a>
        </div>
    </div>

    @include('admin.exams._tabs')
    @include('partials.admin_alerts')

    <!-- Filters -->
    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-4 mb-6">
        <form action="{{ route('admin.exams.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Academic Session</label>
                <select name="academic_session_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">All Sessions</option>
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}" {{ request('academic_session_id') == $session->id ? 'selected' : '' }}>{{ $session->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Class</label>
                <select name="school_class_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ request('school_class_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Exam Type</label>
                <select name="exam_type_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">All Exam Types</option>
                    @foreach($examTypes as $type)
                        <option value="{{ $type->id }}" {{ request('exam_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">All</option>
                    <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Exam name..."
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="w-full bg-indigo-600 text-white font-semibold py-2 px-3 rounded-lg hover:bg-indigo-700 text-sm">Filter</button>
                <a href="{{ route('admin.exams.index') }}" class="w-full text-center bg-slate-100 text-slate-700 font-semibold py-2 px-3 rounded-lg hover:bg-slate-200 text-sm">Clear</a>
            </div>
        </form>
    </div>

    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Session</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Class</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Examination & Type</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Dates</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Subjects</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($exams as $exam)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-slate-800">{{ $exam->academicSession->name ?? '—' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">
                                {{ $exam->schoolClass->name ?? '—' }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-slate-900">{{ $exam->name }}</div>
                            <div class="text-xs text-slate-500">{{ $exam->examType->name ?? '' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-xs text-slate-600">
                            @if($exam->start_date || $exam->end_date)
                                {{ $exam->start_date ? $exam->start_date->format('d M Y') : '?' }}
                                &rarr;
                                {{ $exam->end_date ? $exam->end_date->format('d M Y') : '?' }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-700">
                            {{ $exam->exam_subjects_count }} subject(s)
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $exam->status === 'Active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ $exam->status }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                            <a href="{{ route('admin.marks.index', ['academic_session_id' => $exam->academic_session_id, 'school_class_id' => $exam->school_class_id, 'exam_id' => $exam->id]) }}"
                               class="text-emerald-600 hover:text-emerald-900 font-semibold">Marks</a>
                            <a href="{{ route('admin.exams.show', $exam) }}" class="text-slate-600 hover:text-slate-900">View</a>
                            <a href="{{ route('admin.exams.edit', $exam) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                            <form action="{{ route('admin.exams.destroy', $exam) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Delete examination {{ addslashes($exam->name) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-400">
                            No examinations configured yet. Click <strong>+ Create Examination</strong> to set one up.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $exams->links() }}</div>
</div>
@endsection
