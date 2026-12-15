@extends('layouts.admin')

@section('title', 'Admin - Subject-wise Marks')

@section('content')
<div>
    <div class="mb-6">
        <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Results &amp; Reports</h1>
        <p class="text-slate-500 text-sm mt-1">Inspect subject-wise marks across sessions, classes, and examinations</p>
    </div>

    @include('admin.results._tabs')
    @include('partials.admin_alerts')

    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-5 mb-6">
        <form action="{{ route('admin.results.subjectWise') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-7 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Session</label>
                <select name="academic_session_id" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">All Sessions</option>
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}" {{ $selectedSessionId == $session->id ? 'selected' : '' }}>{{ $session->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Class</label>
                <select name="school_class_id" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Examination</label>
                <select name="exam_id" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">All Exams</option>
                    @foreach($exams as $ex)
                        <option value="{{ $ex->id }}" {{ $selectedExamId == $ex->id ? 'selected' : '' }}>{{ $ex->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Subject</label>
                <select name="subject_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">All Subjects</option>
                    @foreach($examSubjects as $es)
                        <option value="{{ $es->subject_id }}" {{ $selectedSubjectId == $es->subject_id ? 'selected' : '' }}>{{ $es->subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">Draft &amp; Published</option>
                    <option value="Published" {{ request('status') === 'Published' ? 'selected' : '' }}>Published</option>
                    <option value="Draft" {{ request('status') === 'Draft' ? 'selected' : '' }}>Draft</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Student</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or Adm No" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="w-full bg-indigo-600 text-white font-semibold py-2 rounded-lg hover:bg-indigo-700 text-sm">Filter</button>
                <a href="{{ route('admin.results.subjectWise') }}" class="w-full text-center bg-slate-100 text-slate-700 font-semibold py-2 rounded-lg hover:bg-slate-200 text-sm">Clear</a>
            </div>
        </form>
    </div>

    <!-- Subject Statistics -->
    <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Entries</span>
            <p class="text-xl font-extrabold text-slate-900 mt-1">{{ $stats['total_entries'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Present</span>
            <p class="text-xl font-extrabold text-emerald-600 mt-1">{{ $stats['present_count'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Absent</span>
            <p class="text-xl font-extrabold text-red-600 mt-1">{{ $stats['absent_count'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Highest</span>
            <p class="text-xl font-extrabold text-indigo-700 mt-1">{{ $stats['highest_marks'] ?? '—' }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Lowest</span>
            <p class="text-xl font-extrabold text-slate-700 mt-1">{{ $stats['lowest_marks'] ?? '—' }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Average</span>
            <p class="text-xl font-extrabold text-amber-600 mt-1">{{ $stats['average_marks'] ?? '—' }}</p>
        </div>
    </div>

    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Session / Class</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Exam &amp; Subject</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Student</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Attendance</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Marks</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Grade</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Status</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Remarks</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse($marks as $mark)
                    <tr>
                        <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-600">
                            <span class="font-bold text-slate-800">{{ $mark->academicSession->name ?? '—' }}</span><br>
                            {{ $mark->schoolClass->name ?? '—' }}
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <div class="text-sm font-bold text-slate-900">{{ $mark->subject->name ?? '—' }}</div>
                            <div class="text-xs text-slate-500">{{ $mark->exam->name ?? '—' }}</div>
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <div class="text-sm font-semibold text-slate-900">{{ $mark->admission->name ?? '—' }}</div>
                            <div class="text-xs font-mono text-slate-500">{{ optional($mark->enrollment)->display_identifier }}</div>
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap text-center text-xs font-semibold">
                            <span class="px-2 py-0.5 rounded-full {{ $mark->attendance_status === 'Present' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                {{ $mark->attendance_status }}
                            </span>
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap text-center text-sm font-bold text-slate-900">
                            {{ $mark->obtained_marks !== null ? "{$mark->obtained_marks} / {$mark->max_marks}" : "— / {$mark->max_marks}" }}
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap text-center text-xs font-bold text-indigo-700">
                            {{ $mark->grade ?: '—' }}
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $mark->status === 'Published' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $mark->status }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-xs text-slate-600">{{ $mark->remarks ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-8 text-center text-sm text-slate-400">No marks records match your filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $marks->links() }}</div>
</div>
@endsection
