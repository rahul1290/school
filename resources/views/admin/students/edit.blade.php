@extends('layouts.admin')

@section('title', 'Edit Student - Admin')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Edit Student</h1>
            <p class="text-slate-500 text-sm mt-1">Updating record for <span class="font-semibold text-slate-800">{{ $student->name }}</span> (ID #{{ $student->id }})</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.results.studentHistory', ['admission_id' => $student->id]) }}"
               class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-50">
                View Results
            </a>
            <a href="{{ route('admin.students.index') }}"
               class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-200">
                ← Back to Students
            </a>
        </div>
    </div>

    <form action="{{ route('admin.students.update', $student) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.students._form', ['student' => $student, 'activeEnrollment' => $activeEnrollment])

        <div class="mt-6 flex items-center justify-end gap-3">
            <a href="{{ route('admin.students.index') }}"
               class="px-5 py-2.5 bg-slate-100 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-200">
                Cancel
            </a>
            <button type="submit"
                    class="px-6 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition-all">
                Update Student
            </button>
        </div>
    </form>
</div>
@endsection
