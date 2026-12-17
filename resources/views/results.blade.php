@extends('layouts.app')

@section('title', 'Examination Results - Gyanoday Vidya Niketan')

@section('content')
<div class="pb-16">
    <!-- Hero Header Banner -->
    <section class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white pt-10 pb-16 sm:pt-14 sm:pb-20">
        <div class="absolute -top-24 -right-24 w-80 h-80 rounded-full bg-orange-500/20 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-indigo-500/20 blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 border border-white/15 text-orange-200 text-xs font-semibold uppercase tracking-wider mb-4">
                Academic Portal
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight font-['Outfit']">
                Student Examination Results
            </h1>
            <p class="mt-3 text-slate-300 text-sm sm:text-base max-w-2xl mx-auto">
                Select an academic session and class to view class toppers and complete roll-number-wise marks, percentages, and grades.
            </p>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20 print:mt-0 print:px-0 print:max-w-none">
        <!-- Session & Class Selection Card -->
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200/80 p-5 sm:p-6 mb-8 print:hidden">
            <form action="{{ route('public.results.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                <div class="md:col-span-4">
                    <label for="academic_session_id" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Academic Session
                    </label>
                    <select id="academic_session_id" name="academic_session_id"
                            class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl bg-white text-sm font-medium text-slate-800 focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                        @foreach($sessions as $sess)
                            <option value="{{ $sess->id }}" {{ (string) $selectedSessionId === (string) $sess->id ? 'selected' : '' }}>
                                {{ $sess->name }}{{ $sess->is_current ? ' (Current Session)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-4">
                    <label for="school_class_id" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Class
                    </label>
                    <select id="school_class_id" name="school_class_id" required
                            onchange="if(this.value) this.form.submit();"
                            class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl bg-white text-sm font-medium text-slate-800 focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                        <option value="">-- Select Class --</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}" {{ (string) $selectedClassId === (string) $cls->id ? 'selected' : '' }}>
                                {{ $cls->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="search" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Roll No / Name
                    </label>
                    <input id="search" type="text" name="search" value="{{ $search }}"
                           placeholder="Optional filter..."
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div class="md:col-span-2 flex gap-2">
                    <button type="submit"
                            class="w-full px-5 py-2.5 bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white text-sm font-bold rounded-xl shadow-md hover:shadow-lg transition-all cursor-pointer">
                        View Results
                    </button>
                </div>
            </form>

            @if(!$selectedClass && $classes->isNotEmpty())
                <div class="mt-5 pt-4 border-t border-slate-100">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2.5">Quick Select Class ({{ $selectedSession ? $selectedSession->name : 'Current Session' }})</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($classes as $cls)
                            <a href="{{ route('public.results.index', ['academic_session_id' => $selectedSessionId, 'school_class_id' => $cls->id]) }}"
                               class="px-3.5 py-1.5 rounded-lg bg-slate-100 hover:bg-orange-500 hover:text-white text-slate-700 text-xs font-semibold transition-colors">
                                {{ $cls->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        @if($selectedSession && $selectedClass)
            @if($exams->isNotEmpty() && $selectedExam)
                <!-- Exam Tabs -->
                <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 font-['Outfit']">
                            {{ $selectedClass->name }} &mdash; {{ $selectedExam->name }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500">
                            Academic Session: <span class="font-semibold text-slate-700">{{ $selectedSession->name }}</span>
                        </p>
                    </div>

                    @if($exams->count() > 1)
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach($exams as $ex)
                                <a href="{{ route('public.results.index', ['academic_session_id' => $selectedSession->id, 'school_class_id' => $selectedClass->id, 'exam_id' => $ex->id, 'search' => $search ?: null]) }}"
                                   class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-all {{ $ex->id === $selectedExam->id ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:text-indigo-700' }}">
                                    {{ $ex->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if($report && $report['summary']['evaluated_students'] > 0)
                    <!-- TOP 3 STUDENTS HERO MODULE -->
                    @if($topThree->isNotEmpty())
                        <section aria-label="Top 3 Rankers" class="mb-8 rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-6 sm:p-8 text-white shadow-2xl relative overflow-hidden print:hidden">
                            <div class="absolute top-0 right-0 w-72 h-72 bg-amber-400/10 rounded-full blur-3xl pointer-events-none"></div>
                            <div class="absolute bottom-0 left-0 w-72 h-72 bg-orange-500/10 rounded-full blur-3xl pointer-events-none"></div>

                            <div class="relative z-10 text-center mb-8">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-300/30 text-amber-300 text-xs font-bold uppercase tracking-widest">
                                    &#9733; Class Merit Honor Roll &#9733;
                                </span>
                                <h3 class="text-2xl sm:text-3xl font-extrabold font-['Outfit'] mt-2">
                                    Top {{ $topThree->count() }} Performers &mdash; {{ $selectedClass->name }}
                                </h3>
                                <p class="text-slate-300 text-xs sm:text-sm mt-1">
                                    {{ $selectedExam->name }} ({{ $selectedSession->name }})
                                </p>
                            </div>

                            @php
                                $countTop = $topThree->count();
                            @endphp

                            <div class="relative z-10 grid grid-cols-1 {{ $countTop === 1 ? 'md:grid-cols-1 max-w-sm mx-auto' : ($countTop === 2 ? 'md:grid-cols-2 max-w-3xl mx-auto' : 'md:grid-cols-3') }} gap-6 items-end">
                                @foreach($topThree as $index => $topper)
                                    @php
                                        $position = $index + 1;
                                        $student = $topper['admission'];
                                        $enrollment = $topper['enrollment'];
                                        $rollDisplay = $enrollment && $enrollment->roll_no ? $enrollment->roll_no : ($student->admission_no ?: '-');

                                        if ($position === 1) {
                                            $orderClass = $countTop === 3 ? 'order-1 md:order-2 md:-translate-y-3' : 'order-1';
                                            $cardBorder = 'border-amber-400/70 bg-gradient-to-b from-amber-500/20 via-white/10 to-white/5 shadow-[0_0_40px_rgba(251,191,36,0.2)]';
                                            $ringClass = 'ring-4 ring-amber-400';
                                            $badgeBg = 'bg-gradient-to-r from-amber-400 to-orange-500 text-slate-950';
                                            $rankLabel = '1st Rank';
                                            $photoSize = 'w-28 h-28 sm:w-32 sm:h-32';
                                        } elseif ($position === 2) {
                                            $orderClass = $countTop === 3 ? 'order-2 md:order-1' : 'order-2';
                                            $cardBorder = 'border-sky-300/60 bg-gradient-to-b from-sky-400/20 via-white/10 to-white/5 shadow-[0_0_30px_rgba(56,189,248,0.15)]';
                                            $ringClass = 'ring-4 ring-sky-300';
                                            $badgeBg = 'bg-gradient-to-r from-sky-300 to-cyan-300 text-slate-950';
                                            $rankLabel = '2nd Rank';
                                            $photoSize = 'w-24 h-24 sm:w-28 sm:h-28';
                                        } else {
                                            $orderClass = 'order-3 md:order-3';
                                            $cardBorder = 'border-orange-300/40 bg-white/10';
                                            $ringClass = 'ring-4 ring-orange-400/80';
                                            $badgeBg = 'bg-gradient-to-r from-orange-300 to-amber-400 text-slate-950';
                                            $rankLabel = '3rd Rank';
                                            $photoSize = 'w-24 h-24 sm:w-28 sm:h-28';
                                        }
                                    @endphp

                                    <div class="{{ $orderClass }} rounded-2xl border {{ $cardBorder }} backdrop-blur-md p-6 text-center transition-transform duration-300 hover:-translate-y-1">
                                        <div class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider {{ $badgeBg }} shadow-md mb-4">
                                            {{ $rankLabel }}
                                        </div>

                                        <div class="mx-auto {{ $photoSize }} rounded-full overflow-hidden {{ $ringClass }} bg-slate-800 flex items-center justify-center shadow-xl mb-4">
                                            @if($student->student_photo)
                                                <img src="{{ asset($student->student_photo) }}" alt="{{ $student->name }}"
                                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                                     class="w-full h-full object-cover">
                                                <span class="hidden text-3xl font-extrabold text-amber-300 font-['Outfit']">
                                                    {{ strtoupper(substr($student->name, 0, 1)) }}
                                                </span>
                                            @else
                                                <span class="text-3xl font-extrabold text-amber-300 font-['Outfit']">
                                                    {{ strtoupper(substr($student->name, 0, 1)) }}
                                                </span>
                                            @endif
                                        </div>

                                        <h4 class="text-lg sm:text-xl font-extrabold text-white font-['Outfit'] leading-snug">
                                            {{ $student->name }}
                                        </h4>
                                        <p class="text-xs text-slate-300 mt-1">
                                            Roll No: <span class="font-bold text-white">{{ $rollDisplay }}</span>
                                        </p>

                                        <div class="mt-4 pt-4 border-t border-white/15 grid grid-cols-3 gap-2 text-center">
                                            <div>
                                                <span class="block text-[10px] uppercase tracking-wider text-slate-400">Total</span>
                                                <span class="text-sm font-bold text-white">{{ $topper['total_obtained_marks'] }}/{{ $topper['total_max_marks'] }}</span>
                                            </div>
                                            <div>
                                                <span class="block text-[10px] uppercase tracking-wider text-slate-400">Percentage</span>
                                                <span class="text-sm font-extrabold text-amber-300">{{ $topper['percentage'] !== null ? number_format($topper['percentage'], 2) . '%' : '—' }}</span>
                                            </div>
                                            <div>
                                                <span class="block text-[10px] uppercase tracking-wider text-slate-400">Grade</span>
                                                <span class="inline-block px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-xs font-extrabold">
                                                    {{ $topper['overall_grade'] ?? '—' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    <!-- ROLL-NO-WISE STUDENT RESULTS TABLE -->
                    <section aria-label="Class Results List" class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden print:shadow-none print:rounded-none print:border-slate-300">
                        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h3 class="text-lg font-extrabold text-slate-900 font-['Outfit']">
                                    Class Result Sheet
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Showing {{ $displayResults->count() }} published result(s) sorted by Student Name (A&ndash;Z)
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 font-semibold border border-emerald-200">
                                    Passed: {{ $report['summary']['passed_count'] }}
                                </span>
                                @if($report['summary']['average_percentage'] !== null)
                                    <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200">
                                        Class Avg: {{ number_format($report['summary']['average_percentage'], 2) }}%
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50/80">
                                    <tr>
                                        <th class="px-4 py-3.5 text-left text-xs font-bold text-slate-600 uppercase tracking-wider whitespace-nowrap">Serial No</th>
                                        <th class="px-3 py-3.5 text-center text-xs font-bold text-slate-600 uppercase tracking-wider whitespace-nowrap">Rank</th>
                                        <th class="px-4 py-3.5 text-left text-xs font-bold text-slate-600 uppercase tracking-wider whitespace-nowrap">Student Name</th>
                                        @foreach($report['examSubjects'] as $es)
                                            <th class="px-3 py-3.5 text-center text-xs font-bold text-slate-600 uppercase tracking-wider whitespace-nowrap">
                                                {{ $es->subject ? $es->subject->name : 'Subject' }}
                                                <span class="block text-[10px] font-medium text-slate-400">({{ (float) $es->max_marks }})</span>
                                            </th>
                                        @endforeach
                                        <th class="px-4 py-3.5 text-center text-xs font-bold text-slate-600 uppercase tracking-wider whitespace-nowrap">Total</th>
                                        <th class="px-4 py-3.5 text-center text-xs font-bold text-slate-600 uppercase tracking-wider whitespace-nowrap">Percentage</th>
                                        <th class="px-4 py-3.5 text-center text-xs font-bold text-slate-600 uppercase tracking-wider whitespace-nowrap">Grade</th>
                                        <th class="px-4 py-3.5 text-center text-xs font-bold text-slate-600 uppercase tracking-wider whitespace-nowrap">Result</th>
                                        <th class="px-4 py-3.5 text-right text-xs font-bold text-slate-600 uppercase tracking-wider whitespace-nowrap">Marksheet</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @forelse($displayResults as $row)
                                        @php
                                            $student = $row['admission'];
                                        @endphp
                                        <tr class="hover:bg-orange-50/30 transition-colors {{ $row['rank'] === 1 ? 'bg-amber-50/30' : ($row['rank'] === 2 ? 'bg-sky-50/30' : ($row['rank'] === 3 ? 'bg-orange-50/20' : '')) }}">
                                            <td class="px-4 py-3.5 whitespace-nowrap font-mono font-bold text-slate-800">
                                                {{ $loop->iteration }}
                                            </td>
                                            <td class="px-3 py-3.5 whitespace-nowrap text-center">
                                                @if($row['rank'] === 1)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 border border-amber-400 shadow-sm">
                                                        #1
                                                    </span>
                                                @elseif($row['rank'] === 2)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-sky-100 text-sky-800 border border-sky-400 shadow-sm">
                                                        #2
                                                    </span>
                                                @elseif($row['rank'] === 3)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-orange-100 text-orange-800 border border-orange-400 shadow-sm">
                                                        #3
                                                    </span>
                                                @elseif($row['rank'] !== null)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold text-slate-600">
                                                        #{{ $row['rank'] }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-300">—</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap">
                                                <div class="font-bold text-slate-900">{{ $student->name }}</div>
                                            </td>
                                            @foreach($row['subject_rows'] as $subRow)
                                                <td class="px-3 py-3.5 whitespace-nowrap text-center">
                                                    @if($subRow['attendance_status'] === 'Absent')
                                                        <span class="text-xs font-bold text-rose-600">AB</span>
                                                    @elseif($subRow['attendance_status'] === 'Medical')
                                                        <span class="text-xs font-semibold text-amber-600">ML</span>
                                                    @elseif($subRow['attendance_status'] === 'Exempt')
                                                        <span class="text-xs font-semibold text-slate-400">EX</span>
                                                    @elseif($subRow['obtained_marks'] !== null)
                                                        <span class="font-semibold {{ $subRow['passed'] === false ? 'text-rose-600' : 'text-slate-800' }}">
                                                            {{ (float) $subRow['obtained_marks'] }}
                                                        </span>
                                                    @else
                                                        <span class="text-slate-300">—</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="px-4 py-3.5 whitespace-nowrap text-center font-bold text-slate-900">
                                                @if($row['evaluated_subjects'] > 0)
                                                    {{ $row['total_obtained_marks'] }} / {{ $row['total_max_marks'] }}
                                                @else
                                                    <span class="text-slate-300">—</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap text-center font-bold text-indigo-700">
                                                {{ $row['percentage'] !== null ? number_format($row['percentage'], 2) . '%' : '—' }}
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap text-center">
                                                @if($row['overall_grade'])
                                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                        {{ $row['overall_grade'] }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-300">—</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap text-center">
                                                @if($row['result_status'] === 'Pass')
                                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Pass</span>
                                                @elseif($row['result_status'] === 'Fail')
                                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700">Needs Improvement</span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">Pending</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <a href="{{ route('public.results.marksheet', ['admission' => $student->id, 'exam' => $selectedExam->id]) }}"
                                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white border border-indigo-200 transition-colors">
                                                        <span>&#128424; Print</span>
                                                    </a>
                                                    <a href="{{ route('public.results.studentDownload', ['admission' => $student->id, 'exam' => $selectedExam->id]) }}"
                                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 transition-colors">
                                                        <span>&#8681; Download</span>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ 8 + $report['examSubjects']->count() }}" class="px-6 py-10 text-center text-slate-500">
                                                No student records matched your search.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @else
                    <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
                        <p class="text-lg font-bold text-slate-800 font-['Outfit']">Results Not Published Yet</p>
                        <p class="text-sm text-slate-500 mt-1">
                            Published examination marks for <strong>{{ $selectedClass->name }}</strong> ({{ $selectedSession->name }}) are not available yet. Please check back soon.
                        </p>
                    </div>
                @endif
            @else
                <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
                    <p class="text-lg font-bold text-slate-800 font-['Outfit']">No Examinations Found</p>
                    <p class="text-sm text-slate-500 mt-1">
                        No examination results have been configured for <strong>{{ $selectedClass->name }}</strong> in <strong>{{ $selectedSession->name }}</strong> yet.
                    </p>
                </div>
            @endif
        @else
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
                <p class="text-lg font-bold text-slate-800 font-['Outfit']">Select Your Class to View Results</p>
                <p class="text-sm text-slate-500 mt-1">
                    Current Academic Session (<strong>{{ $selectedSession ? $selectedSession->name : 'Default' }}</strong>) is pre-selected above. Choose a class to display the merit toppers and student marks list.
                </p>
            </div>
        @endif
    </div>
</div>
@endsection
