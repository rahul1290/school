@extends('layouts.admin')

@section('title', 'Bulk Import Students (Excel) - Admin')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Bulk Import / Update Students</h1>
            <p class="text-slate-500 text-sm mt-1">Upload an Excel (.xlsx / .xls) or CSV sheet to insert new students or update existing records</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.students.template') }}"
               class="px-4 py-2 bg-indigo-50 text-indigo-700 border border-indigo-200 text-sm font-semibold rounded-xl hover:bg-indigo-100">
                📄 Download Sample Template (.xlsx)
            </a>
            <a href="{{ route('admin.students.export') }}"
               class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-50">
                ⬇ Export Existing Students
            </a>
            <a href="{{ route('admin.students.index') }}"
               class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-200">
                ← Back
            </a>
        </div>
    </div>

    @include('partials.admin_alerts')

    @if($errors->any())
        <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
            <p class="font-bold mb-1">Import Validation Failed (No rows were saved):</p>
            <ul class="list-disc pl-5 space-y-0.5 max-h-60 overflow-y-auto">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Upload Card -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">Upload Student Spreadsheet</h2>

            <form action="{{ route('admin.students.import.store') }}" method="POST" enctype="multipart/form-data" data-loader-text="Uploading & importing student sheet..." class="space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Default Academic Session <span class="text-rose-600">*</span></label>
                    <select name="academic_session_id" required
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-sm focus:ring-2 focus:ring-indigo-500">
                        @foreach($sessions as $sess)
                            <option value="{{ $sess->id }}" {{ old('academic_session_id', $currentSession ? $currentSession->id : '') == $sess->id ? 'selected' : '' }}>
                                {{ $sess->name }} {{ $sess->is_current ? '(Current)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Used for rows where the <strong>Academic Session</strong> column is blank.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Excel / CSV File <span class="text-rose-600">*</span></label>
                    <input type="file" name="file" required accept=".xlsx,.xls,.csv"
                           class="w-full px-3 py-2.5 border-2 border-dashed border-slate-300 rounded-xl bg-slate-50 text-sm text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
                    <p class="text-xs text-slate-500 mt-1">Accepted formats: <code>.xlsx</code>, <code>.xls</code>, <code>.csv</code> (Max 10 MB)</p>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="hidden" name="update_existing" value="0">
                        <input type="checkbox" name="update_existing" value="1"
                               {{ old('update_existing', '1') == '1' ? 'checked' : '' }}
                               class="mt-1 h-4 w-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500">
                        <div>
                            <span class="text-sm font-semibold text-slate-800 block">Update existing students if ID or Admission No matches</span>
                            <span class="text-xs text-slate-500 block mt-0.5">
                                When enabled, rows matching an existing student's <strong>ID</strong> or <strong>Admission No</strong> will update their fields and enrollment. When unchecked, matching rows are skipped.
                            </span>
                        </div>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <a href="{{ route('admin.students.index') }}"
                       class="px-5 py-2.5 bg-slate-100 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-200">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-emerald-700 transition-all">
                        Upload & Process Sheet
                    </button>
                </div>
            </form>
        </div>

        <!-- Instructions & Supported Classes -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
            <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] pb-2 border-b border-slate-100">How Bulk Update & Insert Works</h2>
            <ul class="text-xs text-slate-600 space-y-2.5 list-disc pl-4">
                <li><strong>Tip for Bulk Update:</strong> Click <em>Export Existing Students</em>, edit rows in Excel, and re-upload the sheet.</li>
                <li><strong>Required Columns:</strong> <code>Student Name</code> and <code>Class</code> must be filled for every row.</li>
                <li><strong>Supported Classes:</strong>
                    <span class="inline-block mt-1">
                        @foreach($classes as $cls)
                            <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-800 mr-1 mb-1 inline-block">{{ $cls->code }}</code>
                        @endforeach
                    </span>
                </li>
                <li><strong>Dates:</strong> Standard Excel date cells or <code>YYYY-MM-DD</code> / <code>DD-MM-YYYY</code> work automatically.</li>
                <li><strong>Atomic Rollback:</strong> If any row has an error (e.g. invalid Class or duplicate Admission No), the entire sheet is rolled back safely so no partial data is written.</li>
            </ul>
        </div>
    </div>

    <!-- Supported Column Reference -->
    <div class="mt-6 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-900 font-['Outfit']">Template Column Reference</h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
            @foreach($columns as $key => $label)
                <div class="px-3 py-2 bg-slate-50 rounded-lg border border-slate-200 flex items-center justify-between gap-2">
                    <span class="font-semibold text-slate-800">{{ $label }}</span>
                    <code class="text-[11px] text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded">{{ $key }}</code>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
