@extends('layouts.admin')

@section('title', 'Admin - Subject Details')

@section('content')
<div>
    <div class="flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('admin.subjects.index') }}" class="text-indigo-600 hover:text-indigo-900 font-semibold text-sm">&larr; Back to Subjects</a>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight mt-2">{{ $subject->name }}</h1>
        </div>
        <a href="{{ route('admin.subjects.edit', $subject) }}" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl hover:bg-indigo-700 transition">
            Edit Subject
        </a>
    </div>

    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6 mb-6">
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Subject Code</dt>
                <dd class="mt-1 text-sm font-mono font-semibold text-slate-900">{{ $subject->code ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Status</dt>
                <dd class="mt-1">
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $subject->status === 'Active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $subject->status }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Assigned Classes</dt>
                <dd class="mt-1 flex flex-wrap gap-1.5">
                    @foreach($subject->classes as $cls)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">{{ $cls->name }}</span>
                    @endforeach
                </dd>
            </div>
            @if($subject->description)
                <div class="sm:col-span-3">
                    <dt class="text-xs font-semibold text-slate-500 uppercase">Description</dt>
                    <dd class="mt-1 text-sm text-slate-700">{{ $subject->description }}</dd>
                </div>
            @endif
        </dl>
    </div>

    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
            <h2 class="text-lg font-bold text-slate-800 font-['Outfit']">Examinations Using This Subject</h2>
        </div>
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Session</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Class</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Examination</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Exam Date</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Max Marks</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($subject->examSubjects as $es)
                    <tr>
                        <td class="px-6 py-3 text-sm text-slate-700">{{ $es->exam->academicSession->name ?? '—' }}</td>
                        <td class="px-6 py-3 text-sm text-slate-700">{{ $es->exam->schoolClass->name ?? '—' }}</td>
                        <td class="px-6 py-3 text-sm font-semibold text-indigo-700">
                            <a href="{{ route('admin.exams.show', $es->exam) }}" class="hover:underline">{{ $es->exam->name }}</a>
                        </td>
                        <td class="px-6 py-3 text-sm text-slate-600">{{ $es->exam_date ? $es->exam_date->format('d M Y') : '—' }}</td>
                        <td class="px-6 py-3 text-sm font-semibold text-slate-800">{{ $es->max_marks }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-6 text-center text-sm text-slate-400">Not scheduled in any examination yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
