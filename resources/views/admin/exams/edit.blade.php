@extends('layouts.admin')

@section('title', 'Admin - Edit Examination')

@section('content')
<div>
    <div class="mb-6">
        <a href="{{ route('admin.exams.index') }}" class="text-indigo-600 hover:text-indigo-900 font-semibold text-sm">&larr; Back to Examinations</a>
        <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight mt-2">Edit Examination: {{ $exam->name }}</h1>
    </div>

    @include('partials.admin_alerts')

    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-8">
        <form action="{{ route('admin.exams.update', $exam) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.exams._form')

            <div class="mt-8 pt-6 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('admin.exams.show', $exam) }}" class="px-6 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl hover:bg-slate-200 transition">Cancel</a>
                <button type="submit" class="px-8 py-2.5 bg-indigo-600 text-white font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition">
                    Update Examination
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
