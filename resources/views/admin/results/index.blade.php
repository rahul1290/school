@extends('layouts.admin')

@section('title', 'Admin - Results & Reports')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 print:hidden">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Results &amp; Reports</h1>
            <p class="text-slate-500 text-sm mt-1">Class-wise examination results, totals, percentages, grades, and printable marksheets</p>
        </div>
        @if($report)
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-semibold rounded-xl shadow-sm hover:bg-slate-50">
                Print Class Report
            </button>
        @endif
    </div>

    @include('admin.results._tabs')
    @include('partials.admin_alerts')

    <!-- Filter Form -->
    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-5 mb-6 print:hidden">
        <form action="{{ route('admin.results.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Academic Session</label>
                <select name="academic_session_id" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white">
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}" {{ $selectedSessionId == $session->id ? 'selected' : '' }}>{{ $session->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Class</label>
                <select name="school_class_id" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white">
                    <option value="">Select Class</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Examination</label>
                <select name="exam_id" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white">
                    <option value="">Select Exam</option>
                    @foreach($exams as $ex)
                        <option value="{{ $ex->id }}" {{ $selectedExamId == $ex->id ? 'selected' : '' }}>{{ $ex->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Marks Scope</label>
                <select name="scope" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white">
                    <option value="published" {{ $scope === 'published' ? 'selected' : '' }}>Published Only (Official)</option>
                    <option value="all" {{ $scope === 'all' ? 'selected' : '' }}>Include Drafts (Preview)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Search Student</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Name or Roll/Adm No"
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm">
            </div>
            <div>
                <button type="submit" class="w-full bg-indigo-600 text-white font-semibold py-2 px-4 rounded-xl hover:bg-indigo-700 text-sm">
                    Generate Report
                </button>
            </div>
        </form>
    </div>

    @if($report)
        @php $summary = $report['summary']; @endphp

        <!-- Print Header -->
        <div class="hidden print:block mb-6">
            <h1 class="text-2xl font-extrabold text-center uppercase">Gyanoday Vidya Niketan — Class Result Report</h1>
            <p class="text-center text-sm mt-1">
                Session: {{ $selectedSession->name }} | Class: {{ $selectedClass->name }} | Examination: {{ $selectedExam->name }}
            </p>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <span class="text-xs font-semibold text-slate-500 uppercase">Enrolled</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summary['total_students'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <span class="text-xs font-semibold text-slate-500 uppercase">Evaluated</span>
                <p class="text-2xl font-extrabold text-indigo-700 mt-1">{{ $summary['evaluated_students'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <span class="text-xs font-semibold text-slate-500 uppercase">Passed</span>
                <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $summary['passed_count'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <span class="text-xs font-semibold text-slate-500 uppercase">Failed</span>
                <p class="text-2xl font-extrabold text-red-600 mt-1">{{ $summary['failed_count'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <span class="text-xs font-semibold text-slate-500 uppercase">Class Avg %</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summary['average_percentage'] !== null ? $summary['average_percentage'] . '%' : '—' }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <span class="text-xs font-semibold text-slate-500 uppercase">Highest %</span>
                <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $summary['highest_percentage'] !== null ? $summary['highest_percentage'] . '%' : '—' }}</p>
            </div>
        </div>

        @if($publishedOnly && $summary['evaluated_students'] === 0 && $summary['total_students'] > 0)
            <div class="mb-6 bg-amber-50 border border-amber-300 text-amber-800 px-4 py-3 rounded-xl text-sm flex items-center justify-between print:hidden">
                <span>No published marks found for this exam yet. Marks may still be saved as Draft.</span>
                <a href="{{ route('admin.results.index', ['academic_session_id' => $selectedSessionId, 'school_class_id' => $selectedClassId, 'exam_id' => $selectedExamId, 'scope' => 'all']) }}"
                   class="font-bold underline ml-4">Preview with Draft Marks</a>
            </div>
        @endif

        <!-- Results Table -->
        <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Roll / Adm</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Student Name</th>
                        @foreach($report['examSubjects'] as $es)
                            <th class="px-3 py-3 text-center text-xs font-semibold text-slate-500 uppercase">
                                {{ $es->subject->name }}<br>
                                <span class="text-[10px] font-normal text-slate-400">({{ $es->max_marks }})</span>
                            </th>
                        @endforeach
                        <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Total</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase">%</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Grade</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Result</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Rank</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase print:hidden">Marksheet</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($report['results'] as $row)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-4 py-3 whitespace-nowrap text-xs font-mono font-semibold text-slate-700">
                                {{ $row['enrollment']->display_identifier }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-bold text-slate-900">
                                {{ $row['admission']->name }}
                            </td>
                            @foreach($row['subject_rows'] as $subRow)
                                <td class="px-3 py-3 whitespace-nowrap text-center text-sm">
                                    @if($subRow['attendance_status'] === 'Absent')
                                        <span class="text-xs font-bold text-red-600">AB</span>
                                    @elseif($subRow['attendance_status'] === 'Medical')
                                        <span class="text-xs font-semibold text-amber-600">ML</span>
                                    @elseif($subRow['attendance_status'] === 'Exempt')
                                        <span class="text-xs font-semibold text-slate-400">EX</span>
                                    @elseif($subRow['obtained_marks'] !== null)
                                        <span class="font-semibold {{ $subRow['passed'] === false ? 'text-red-600' : 'text-slate-800' }}">
                                            {{ $subRow['obtained_marks'] }}
                                        </span>
                                        @if($subRow['grade'])
                                            <span class="text-[11px] text-slate-400">({{ $subRow['grade'] }})</span>
                                        @endif
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-bold text-slate-900">
                                @if($row['evaluated_subjects'] > 0)
                                    {{ $row['total_obtained_marks'] }} / {{ $row['total_max_marks'] }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-bold text-indigo-700">
                                {{ $row['percentage'] !== null ? $row['percentage'] . '%' : '—' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center text-xs font-bold">
                                {{ $row['overall_grade'] ?: '—' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                @if($row['result_status'] === 'Pass')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Pass</span>
                                @elseif($row['result_status'] === 'Fail')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-800">Fail</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-500">Pending</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-bold text-slate-700">
                                {{ $row['rank'] ? '#' . $row['rank'] : '—' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-xs font-semibold print:hidden">
                                <a href="{{ route('admin.results.marksheet', ['admission' => $row['admission']->id, 'exam' => $selectedExam->id, 'scope' => $scope]) }}"
                                   target="_blank" class="text-indigo-600 hover:text-indigo-900">
                                    View / Print
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 8 + $report['examSubjects']->count() }}" class="px-6 py-8 text-center text-sm text-slate-400">
                                No students found in this class and session.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-12 text-center text-slate-500">
            Select an <strong>Academic Session</strong>, <strong>Class</strong>, and <strong>Examination</strong> above to generate the class-wise results report.
        </div>
    @endif
</div>
@endsection
