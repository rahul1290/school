@extends('layouts.admin')

@section('title', 'Admin - Academic Sessions & Enrollments')

@section('content')
<div>
    <div class="mb-6">
        <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Exam Management</h1>
        <p class="text-slate-500 text-sm mt-1">Manage academic sessions and class-wise student enrollments</p>
    </div>

    @include('admin.exams._tabs')
    @include('partials.admin_alerts')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Create Session -->
        <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-800 font-['Outfit'] mb-4">Add Academic Session</h2>
            <form action="{{ route('admin.sessions.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Session Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. 2027-28"
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Start Date</label>
                        <input type="date" name="start_date" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">End Date</label>
                        <input type="date" name="end_date" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_current" value="1" class="h-4 w-4 text-indigo-600 rounded border-slate-300">
                    <span>Set as current active session</span>
                </label>
                <button type="submit" class="w-full bg-indigo-600 text-white font-semibold py-2.5 rounded-xl hover:bg-indigo-700 transition text-sm">
                    Create Session
                </button>
            </form>
        </div>

        <!-- Sessions List -->
        <div class="lg:col-span-2 bg-white shadow-sm rounded-2xl border border-slate-200 overflow-x-auto">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                <h2 class="text-lg font-bold text-slate-800 font-['Outfit']">Academic Sessions</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Session</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Duration</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Students</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Exams</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($sessions as $session)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm font-bold text-slate-900">{{ $session->name }}</span>
                                @if($session->is_current)
                                    <span class="ml-2 px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-100 text-emerald-800">Current</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-slate-600">
                                {{ $session->start_date ? $session->start_date->format('d M Y') : '—' }}
                                &rarr;
                                {{ $session->end_date ? $session->end_date->format('d M Y') : '—' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-700">{{ $session->enrollments_count }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-700">{{ $session->exams_count }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-xs font-semibold space-x-2">
                                @if(! $session->is_current)
                                    <form action="{{ route('admin.sessions.setCurrent', $session) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-indigo-600 hover:text-indigo-900">Set Current</button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.sessions.sync', $session) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="text-emerald-600 hover:text-emerald-900">Sync Approved Admissions</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Enrollments Management -->
    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6 mb-6">
        <h2 class="text-lg font-bold text-slate-800 font-['Outfit'] mb-4">Enroll / Assign Student to Session & Class</h2>
        <form action="{{ route('admin.enrollments.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Academic Session</label>
                <select name="academic_session_id" required class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white">
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}" {{ $selectedSessionId == $session->id ? 'selected' : '' }}>{{ $session->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Class</label>
                <select name="school_class_id" required class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white">
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Approved Student</label>
                <select name="admission_id" required class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white">
                    <option value="">Select Student</option>
                    @foreach($approvedAdmissions as $adm)
                        <option value="{{ $adm->id }}">
                            {{ $adm->name }} ({{ $adm->admission_no ? 'Adm# ' . $adm->admission_no : 'ID# ' . $adm->id }} - Class {{ $adm->class }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <input type="text" name="roll_no" placeholder="Roll No (opt)" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm">
                <button type="submit" class="px-5 py-2 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 text-sm whitespace-nowrap">
                    Enroll
                </button>
            </div>
        </form>
    </div>

    <!-- Enrolled Students Filter & Table -->
    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-4 mb-4">
        <form action="{{ route('admin.sessions.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Session</label>
                <select name="session_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}" {{ $selectedSessionId == $session->id ? 'selected' : '' }}>{{ $session->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Class</label>
                <select name="class_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Search Student</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, Admission or Roll No"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="w-full bg-indigo-600 text-white font-semibold py-2 rounded-lg hover:bg-indigo-700 text-sm">Filter</button>
                <a href="{{ route('admin.sessions.index') }}" class="w-full text-center bg-slate-100 text-slate-700 font-semibold py-2 rounded-lg hover:bg-slate-200 text-sm">Clear</a>
            </div>
        </form>
    </div>

    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Admission / Roll No</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Student Name</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Session</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Class & Roll Update</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($enrollments as $enr)
                    <tr>
                        <td class="px-6 py-3 whitespace-nowrap text-sm font-mono text-slate-700">
                            {{ $enr->display_identifier }}
                            @if($enr->admission && $enr->admission->admission_no)
                                <span class="block text-xs text-slate-400">Adm: {{ $enr->admission->admission_no }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-3 whitespace-nowrap">
                            <div class="text-sm font-bold text-slate-900">{{ $enr->admission->name ?? 'Unknown' }}</div>
                            <div class="text-xs text-slate-500">{{ $enr->admission->father_name ?? '' }}</div>
                        </td>
                        <td class="px-6 py-3 whitespace-nowrap text-sm text-slate-700">{{ $enr->academicSession->name ?? '—' }}</td>
                        <td class="px-6 py-3 whitespace-nowrap">
                            <form action="{{ route('admin.enrollments.update', $enr) }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <select name="school_class_id" class="px-2 py-1 border border-slate-300 rounded-lg text-xs bg-white">
                                    @foreach($classes as $cls)
                                        <option value="{{ $cls->id }}" {{ $enr->school_class_id == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="roll_no" value="{{ $enr->roll_no }}" placeholder="Roll No" class="w-24 px-2 py-1 border border-slate-300 rounded-lg text-xs">
                                <select name="status" class="px-2 py-1 border border-slate-300 rounded-lg text-xs bg-white">
                                    @foreach(['Active', 'Promoted', 'Inactive'] as $st)
                                        <option value="{{ $st }}" {{ $enr->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3 py-1 bg-slate-800 text-white rounded-lg text-xs font-semibold hover:bg-slate-900">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-400">No enrolled students found for the selected filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $enrollments->links() }}</div>
</div>
@endsection
