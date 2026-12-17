@extends('layouts.app')

@section('title', 'Our Toppers - Gyanoday Vidya Niketan')

@section('content')
<div class="pb-16">
    <!-- Hero Header Banner -->
    <section class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white pt-10 pb-16 sm:pt-14 sm:pb-20">
        <div class="absolute -top-24 -right-24 w-80 h-80 rounded-full bg-amber-400/20 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-orange-500/20 blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-amber-400/15 border border-amber-300/30 text-amber-300 text-xs font-bold uppercase tracking-wider mb-4">
                &#9733; Academic Excellence &#9733;
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight font-['Outfit']">
                Our School Toppers
            </h1>
            <p class="mt-3 text-slate-300 text-sm sm:text-base max-w-2xl mx-auto">
                Celebrating the 1st, 2nd, and 3rd rank holders across every class for their dedication and academic achievement.
            </p>
        </div>
    </section>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20">
        <!-- Session & Exam Filter -->
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200/80 p-5 sm:p-6 mb-8">
            <form action="{{ route('public.toppers.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-10 gap-4 items-end">
                <div class="md:col-span-4">
                    <label for="academic_session_id" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Academic Session
                    </label>
                    <select id="academic_session_id" name="academic_session_id"
                            onchange="this.form.submit()"
                            class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl bg-white text-sm font-medium text-slate-800 focus:ring-2 focus:ring-orange-500">
                        @foreach($sessions as $sess)
                            <option value="{{ $sess->id }}" {{ (string) $selectedSessionId === (string) $sess->id ? 'selected' : '' }}>
                                {{ $sess->name }}{{ $sess->is_current ? ' (Current Session)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-4">
                    <label for="exam_type_id" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Examination
                    </label>
                    <select id="exam_type_id" name="exam_type_id"
                            onchange="this.form.submit()"
                            class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl bg-white text-sm font-medium text-slate-800 focus:ring-2 focus:ring-orange-500">
                        <option value="">Latest Published Exam (Per Class)</option>
                        @foreach($examTypes as $et)
                            <option value="{{ $et->id }}" {{ (string) $selectedExamTypeId === (string) $et->id ? 'selected' : '' }}>
                                {{ $et->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <button type="submit"
                            class="w-full px-5 py-2.5 bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white text-sm font-bold rounded-xl shadow-md hover:shadow-lg transition-all cursor-pointer">
                        Show Toppers
                    </button>
                </div>
            </form>
        </div>

        @if($selectedSession)
            <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900 font-['Outfit']">
                            Class-Wise Toppers &mdash; {{ $selectedSession->name }}
                        </h2>
                        <p class="text-xs text-slate-500">
                            {{ $selectedExamType ? $selectedExamType->name : 'Latest published examination results per class' }}
                        </p>
                    </div>
                    <a href="{{ route('public.results.index', ['academic_session_id' => $selectedSession->id]) }}"
                       class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                        View Detailed Exam Results &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-5 py-3.5 text-center text-xs font-bold text-slate-600 uppercase tracking-wider w-16">SN</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Class</th>
                                <th class="px-6 py-3.5 text-center text-xs font-bold text-amber-700 uppercase tracking-wider bg-amber-50/50">1st Rank</th>
                                <th class="px-6 py-3.5 text-center text-xs font-bold text-sky-700 uppercase tracking-wider bg-sky-50/50">2nd Rank</th>
                                <th class="px-6 py-3.5 text-center text-xs font-bold text-orange-700 uppercase tracking-wider bg-orange-50/50">3rd Rank</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($classToppers as $item)
                                @php
                                    $cls = $item['schoolClass'];
                                    $exam = $item['exam'];
                                    $first = $item['first'];
                                    $second = $item['second'];
                                    $third = $item['third'] ?? null;

                                    $rankSlots = [
                                        [
                                            'data' => $first,
                                            'badge' => '1st',
                                            'cellBg' => 'bg-amber-50/20',
                                            'frame' => 'border-amber-400 bg-amber-50',
                                            'initial' => 'text-amber-700',
                                            'badgeBg' => 'bg-amber-400 text-slate-950',
                                            'pctPill' => 'bg-amber-100 text-amber-800 border-amber-300',
                                        ],
                                        [
                                            'data' => $second,
                                            'badge' => '2nd',
                                            'cellBg' => 'bg-sky-50/20',
                                            'frame' => 'border-sky-400 bg-sky-50',
                                            'initial' => 'text-sky-700',
                                            'badgeBg' => 'bg-sky-400 text-slate-950',
                                            'pctPill' => 'bg-sky-100 text-sky-800 border-sky-300',
                                        ],
                                        [
                                            'data' => $third,
                                            'badge' => '3rd',
                                            'cellBg' => 'bg-orange-50/20',
                                            'frame' => 'border-orange-400 bg-orange-50',
                                            'initial' => 'text-orange-700',
                                            'badgeBg' => 'bg-orange-400 text-slate-950',
                                            'pctPill' => 'bg-orange-100 text-orange-800 border-orange-300',
                                        ],
                                    ];
                                @endphp
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-5 py-5 text-center font-mono font-bold text-slate-700 align-middle">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="px-5 py-5 align-middle">
                                        <div class="text-base font-extrabold text-slate-900 font-['Outfit']">{{ $cls->name }}</div>
                                        @if($exam)
                                            <div class="text-xs text-slate-500 mt-0.5">{{ $exam->name }}</div>
                                            <a href="{{ route('public.results.index', ['academic_session_id' => $selectedSession->id, 'school_class_id' => $cls->id, 'exam_id' => $exam->id]) }}"
                                               class="inline-block mt-1 text-[11px] font-semibold text-indigo-600 hover:underline">
                                                Class Result &rarr;
                                            </a>
                                        @else
                                            <div class="text-xs text-slate-400 mt-0.5">No published result</div>
                                        @endif
                                    </td>

                                    @foreach($rankSlots as $slot)
                                        <td class="px-6 py-5 text-center align-middle {{ $slot['cellBg'] }}">
                                            @if($slot['data'])
                                                @php $student = $slot['data']['admission']; @endphp
                                                <div class="inline-flex flex-col items-center">
                                                    <div class="relative mb-2.5">
                                                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden border-2 {{ $slot['frame'] }} shadow-sm flex items-center justify-center">
                                                            @if($student->student_photo)
                                                                <img src="{{ asset($student->student_photo) }}" alt="{{ $student->name }}"
                                                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                                                     class="w-full h-full object-cover">
                                                                <span class="hidden text-2xl font-extrabold {{ $slot['initial'] }} font-['Outfit']">
                                                                    {{ strtoupper(substr($student->name, 0, 1)) }}
                                                                </span>
                                                            @else
                                                                <span class="text-2xl font-extrabold {{ $slot['initial'] }} font-['Outfit']">
                                                                    {{ strtoupper(substr($student->name, 0, 1)) }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <span class="absolute -top-2 -right-2 px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $slot['badgeBg'] }} shadow">
                                                            {{ $slot['badge'] }}
                                                        </span>
                                                    </div>
                                                    <div class="font-bold text-slate-900 text-sm sm:text-base leading-snug">{{ $student->name }}</div>
                                                    <div class="mt-0.5 inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $slot['pctPill'] }} border">
                                                        {{ $slot['data']['percentage'] !== null ? number_format($slot['data']['percentage'], 2) . '%' : '—' }}
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-xs text-slate-400 italic">{{ $first ? '—' : 'Result awaited' }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                        No classes configured yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
