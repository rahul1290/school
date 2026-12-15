@extends('layouts.admin')

@section('title', 'Admin - Examination Details')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <a href="{{ route('admin.exams.index') }}" class="text-indigo-600 hover:text-indigo-900 font-semibold text-sm">&larr; Back to Examinations</a>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight mt-2">{{ $exam->name }}</h1>
            <p class="text-slate-500 text-sm">
                Session {{ $exam->academicSession->name ?? '—' }} &bull; {{ $exam->schoolClass->name ?? '—' }} &bull; {{ $exam->examType->name ?? '' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.results.index', ['academic_session_id' => $exam->academic_session_id, 'school_class_id' => $exam->school_class_id, 'exam_id' => $exam->id]) }}"
               class="px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-50 transition">
                View Results
            </a>
            <a href="{{ route('admin.exams.edit', $exam) }}"
               class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl hover:bg-indigo-700 transition">
                Edit Configuration
            </a>
        </div>
    </div>

    @include('partials.admin_alerts')

    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6 mb-6">
        <dl class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Academic Session</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900">{{ $exam->academicSession->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Class</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900">{{ $exam->schoolClass->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Exam Window</dt>
                <dd class="mt-1 text-sm text-slate-700">
                    {{ $exam->start_date ? $exam->start_date->format('d M Y') : '—' }}
                    &rarr;
                    {{ $exam->end_date ? $exam->end_date->format('d M Y') : '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Status</dt>
                <dd class="mt-1">
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $exam->status === 'Active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $exam->status }}
                    </span>
                </dd>
            </div>
        </dl>
        @if($exam->description)
            <p class="mt-4 pt-4 border-t border-slate-100 text-sm text-slate-600">{{ $exam->description }}</p>
        @endif
    </div>

    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-x-auto">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
            <h2 class="text-lg font-bold text-slate-800 font-['Outfit']">Configured Subjects &amp; Schedule</h2>
        </div>
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Subject</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Exam Date</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Max Marks</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Pass Marks</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Grading</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase">Marks Entry</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($exam->examSubjects as $es)
                    <tr>
                        <td class="px-6 py-4 text-sm font-bold text-slate-900">
                            {{ $es->subject->name ?? '—' }}
                            @if($es->subject && $es->subject->code)
                                <span class="ml-1.5 text-xs font-mono bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded">{{ $es->subject->code }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $es->exam_date ? $es->exam_date->format('d M Y') : '—' }}</td>
                        <td class="px-6 py-4 text-sm font-semibold text-slate-900">{{ $es->max_marks }}</td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $es->pass_marks !== null ? $es->pass_marks : '—' }}</td>
                        <td class="px-6 py-4 text-xs font-semibold">
                            {{ $es->is_grading_enabled ? 'Enabled' : 'Disabled' }}
                        </td>
                        <td class="px-6 py-4 text-right text-sm">
                            <a href="{{ route('admin.marks.index', ['academic_session_id' => $exam->academic_session_id, 'school_class_id' => $exam->school_class_id, 'exam_id' => $exam->id, 'subject_id' => $es->subject_id]) }}"
                               class="text-indigo-600 hover:text-indigo-900 font-semibold">
                                Enter Marks &rarr;
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
