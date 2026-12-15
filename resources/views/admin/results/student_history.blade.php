@extends('layouts.admin')

@section('title', 'Admin - Student Historical Results')

@section('content')
<div>
    <div class="mb-6">
        <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Results &amp; Reports</h1>
        <p class="text-slate-500 text-sm mt-1">View a student's complete examination history across all academic sessions</p>
    </div>

    @include('admin.results._tabs')
    @include('partials.admin_alerts')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Student Directory -->
        <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-hidden h-fit">
            <div class="p-4 border-b border-slate-200 bg-slate-50">
                <form action="{{ route('admin.results.studentHistory') }}" method="GET" class="flex gap-2">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search student name or adm no..."
                           class="flex-1 px-3 py-2 border border-slate-300 rounded-xl text-sm">
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white font-semibold rounded-xl text-sm hover:bg-indigo-700">Find</button>
                </form>
            </div>
            <div class="divide-y divide-slate-100 max-h-[540px] overflow-y-auto">
                @forelse($students as $stu)
                    <a href="{{ route('admin.results.studentHistory', ['admission_id' => $stu->id, 'search' => $search, 'scope' => $scope]) }}"
                       class="block px-5 py-3.5 hover:bg-indigo-50/50 transition {{ $selectedStudent && $selectedStudent->id === $stu->id ? 'bg-indigo-50 border-l-4 border-indigo-600' : '' }}">
                        <div class="text-sm font-bold text-slate-900">{{ $stu->name }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Adm#: {{ $stu->admission_no ?: 'N/A' }} &bull; Current Class: {{ $stu->class }}
                        </div>
                    </a>
                @empty
                    <div class="p-6 text-center text-sm text-slate-400">No students found.</div>
                @endforelse
            </div>
            <div class="p-3 border-t border-slate-100">{{ $students->links() }}</div>
        </div>

        <!-- Historical Results -->
        <div class="lg:col-span-2 space-y-6">
            @if($selectedStudent)
                <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900 font-['Outfit']">{{ $selectedStudent->name }}</h2>
                        <p class="text-sm text-slate-500">
                            Admission No: {{ $selectedStudent->admission_no ?: 'N/A' }} &bull; Father: {{ $selectedStudent->father_name }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($selectedStudent->enrollments()->exists())
                            @php $latestEnr = $selectedStudent->enrollments()->orderByDesc('academic_session_id')->first(); @endphp
                            @if($latestEnr)
                                <a href="{{ route('admin.results.sessionMarksheet', ['admission' => $selectedStudent->id, 'academicSession' => $latestEnr->academic_session_id, 'scope' => $scope]) }}"
                                   target="_blank"
                                   class="px-3.5 py-2 bg-emerald-600 text-white rounded-xl text-xs font-semibold hover:bg-emerald-700 transition">
                                    Print Session Marksheet
                                </a>
                            @endif
                        @endif
                        <form action="{{ route('admin.results.studentHistory') }}" method="GET" class="flex items-center gap-2">
                            <input type="hidden" name="admission_id" value="{{ $selectedStudent->id }}">
                            <input type="hidden" name="search" value="{{ $search }}">
                            <select name="scope" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold bg-white">
                                <option value="all" {{ $scope === 'all' ? 'selected' : '' }}>All Marks (Published + Draft)</option>
                                <option value="published" {{ $scope === 'published' ? 'selected' : '' }}>Published Results Only</option>
                            </select>
                        </form>
                    </div>
                </div>

                @forelse($history as $item)
                    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800">
                                        Session {{ $item['exam']->academicSession->name ?? '—' }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-200 text-slate-700">
                                        {{ $item['exam']->schoolClass->name ?? '—' }}
                                    </span>
                                    <h3 class="text-base font-bold text-slate-900">{{ $item['exam']->name }}</h3>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="text-sm font-bold text-indigo-700">
                                    {{ $item['percentage'] !== null ? $item['percentage'] . '%' : '—' }}
                                    @if($item['overall_grade']) ({{ $item['overall_grade'] }}) @endif
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $item['result_status'] === 'Pass' ? 'bg-emerald-100 text-emerald-800' : ($item['result_status'] === 'Fail' ? 'bg-red-100 text-red-800' : 'bg-slate-200 text-slate-600') }}">
                                    {{ $item['result_status'] }}
                                </span>
                                <a href="{{ route('admin.results.marksheet', ['admission' => $selectedStudent->id, 'exam' => $item['exam']->id, 'scope' => $scope]) }}"
                                   target="_blank" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 underline">
                                    Marksheet
                                </a>
                            </div>
                        </div>
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-white">
                                <tr>
                                    <th class="px-5 py-2.5 text-left text-xs font-semibold text-slate-500 uppercase">Subject</th>
                                    <th class="px-5 py-2.5 text-center text-xs font-semibold text-slate-500 uppercase">Max</th>
                                    <th class="px-5 py-2.5 text-center text-xs font-semibold text-slate-500 uppercase">Obtained</th>
                                    <th class="px-5 py-2.5 text-center text-xs font-semibold text-slate-500 uppercase">Grade</th>
                                    <th class="px-5 py-2.5 text-center text-xs font-semibold text-slate-500 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($item['subject_rows'] as $subRow)
                                    <tr>
                                        <td class="px-5 py-2.5 text-sm font-medium text-slate-800">{{ $subRow['subject']->name ?? '—' }}</td>
                                        <td class="px-5 py-2.5 text-center text-sm text-slate-600">{{ $subRow['max_marks'] }}</td>
                                        <td class="px-5 py-2.5 text-center text-sm font-bold text-slate-900">
                                            @if($subRow['attendance_status'] && $subRow['attendance_status'] !== 'Present')
                                                <span class="text-xs text-red-600">{{ $subRow['attendance_status'] }}</span>
                                            @else
                                                {{ $subRow['obtained_marks'] !== null ? $subRow['obtained_marks'] : '—' }}
                                            @endif
                                        </td>
                                        <td class="px-5 py-2.5 text-center text-xs font-bold text-indigo-700">{{ $subRow['grade'] ?: '—' }}</td>
                                        <td class="px-5 py-2.5 text-center text-xs text-slate-500">{{ $subRow['status'] ?: 'Not Entered' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-slate-50">
                                <tr>
                                    <td class="px-5 py-2.5 text-xs font-bold text-slate-700 uppercase">Grand Total</td>
                                    <td class="px-5 py-2.5 text-center text-sm font-bold text-slate-800">{{ $item['total_max_marks'] }}</td>
                                    <td class="px-5 py-2.5 text-center text-sm font-bold text-indigo-700">{{ $item['total_obtained_marks'] }}</td>
                                    <td class="px-5 py-2.5 text-center text-xs font-bold text-slate-800">{{ $item['overall_grade'] ?: '—' }}</td>
                                    <td class="px-5 py-2.5 text-center text-xs font-bold text-slate-800">{{ $item['percentage'] !== null ? $item['percentage'] . '%' : '—' }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @empty
                    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-400">
                        No examinations or marks records found for {{ $selectedStudent->name }}.
                    </div>
                @endforelse
            @else
                <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-12 text-center text-slate-500">
                    Select a student from the left list to view their examination results across all academic sessions.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
