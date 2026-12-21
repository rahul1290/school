@extends('layouts.admin')

@section('title', 'Admin - Academic Calendars')

@section('content')
<div>
    @include('admin.academics._tabs')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Add / Edit Academic Calendar -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">
                {{ $editingCalendar ? 'Edit Academic Calendar' : 'Add Academic Calendar' }}
            </h2>

            <form action="{{ $editingCalendar ? route('admin.academics.calendars.update', $editingCalendar) : route('admin.academics.calendars.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  data-loader-text="{{ $editingCalendar ? 'Updating academic calendar...' : 'Uploading academic calendar...' }}"
                  class="space-y-4">
                @csrf
                @if($editingCalendar)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Academic Year <span class="text-red-500">*</span></label>
                    <input type="text" name="academic_year" required
                           value="{{ old('academic_year', $editingCalendar ? $editingCalendar->academic_year : '2026-27') }}"
                           placeholder="e.g. 2026-27"
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Calendar Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required
                           value="{{ old('title', $editingCalendar ? $editingCalendar->title : '') }}"
                           placeholder="e.g. Annual Academic Calendar 2026-27"
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Description</label>
                    <textarea name="description" rows="3"
                              placeholder="Optional notes on term dates, holidays, or exams..."
                              class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">{{ old('description', $editingCalendar ? $editingCalendar->description : '') }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Calendar Document (PDF or Image) {!! $editingCalendar ? '<span class="text-xs font-normal text-slate-400">(Leave blank to keep current)</span>' : '<span class="text-red-500">*</span>' !!}
                    </label>
                    <input type="file" name="document" accept=".pdf,image/*" {{ $editingCalendar ? '' : 'required' }}
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    @if($editingCalendar && $editingCalendar->document_path)
                        <div class="mt-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                            @if($editingCalendar->document_type === 'image')
                                <img src="{{ asset($editingCalendar->document_path) }}" alt="{{ $editingCalendar->title }}"
                                     class="h-24 w-full object-cover rounded-lg mb-2">
                            @endif
                            <a href="{{ asset($editingCalendar->document_path) }}" target="_blank"
                               class="text-xs font-semibold text-indigo-600 hover:underline">
                                Preview current {{ strtoupper($editingCalendar->document_type ?: 'document') }} &rarr;
                            </a>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 items-center">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Display Order</label>
                        <input type="number" min="0" name="display_order"
                               value="{{ old('display_order', $editingCalendar ? $editingCalendar->display_order : ($calendars->count() + 1)) }}"
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="pt-4">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1"
                                   {{ old('is_active', $editingCalendar ? ($editingCalendar->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}
                                   class="h-4 w-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500">
                            <span>Active</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    @if($editingCalendar)
                        <a href="{{ route('admin.academics.calendars.index') }}"
                           class="px-4 py-2 bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-200">
                            Cancel
                        </a>
                    @endif
                    <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        {{ $editingCalendar ? 'Update Calendar' : 'Add Calendar' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Existing Calendars -->
        <div class="lg:col-span-2 space-y-4">
            @forelse($calendars as $cal)
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
                    <div class="flex items-start gap-4 min-w-0">
                        @if($cal->document_type === 'image' && $cal->document_path)
                            <img src="{{ asset($cal->document_path) }}" alt="{{ $cal->title }}"
                                 class="w-20 h-20 object-cover rounded-xl border border-slate-200 flex-shrink-0">
                        @else
                            <div class="w-16 h-16 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center font-extrabold text-xs flex-shrink-0">
                                {{ strtoupper($cal->document_type ?: 'PDF') }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold border border-indigo-100">
                                    {{ $cal->academic_year }}
                                </span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-xs font-mono">
                                    Order #{{ $cal->display_order }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $cal->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $cal->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 font-['Outfit']">{{ $cal->title }}</h3>
                            @if($cal->description)
                                <p class="text-xs text-slate-600 mt-1">{{ $cal->description }}</p>
                            @endif
                            @if($cal->document_path)
                                <div class="mt-2 flex flex-wrap gap-3 text-xs font-semibold">
                                    <a href="{{ asset($cal->document_path) }}" target="_blank" class="text-indigo-600 hover:underline">
                                        Preview Document &rarr;
                                    </a>
                                    <a href="{{ route('public.academics.calendar.download', $cal) }}" class="text-emerald-600 hover:underline">
                                        Download
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex sm:flex-col items-center sm:items-end gap-2 flex-shrink-0">
                        <a href="{{ route('admin.academics.calendars.index', ['edit' => $cal->id]) }}"
                           class="px-3 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-semibold">
                            Edit
                        </a>
                        <form action="{{ route('admin.academics.calendars.destroy', $cal) }}" method="POST"
                              data-loader-text="Deleting calendar..."
                              onsubmit="return confirm('Delete academic calendar {{ addslashes($cal->title) }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-3 py-1.5 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg text-xs font-semibold">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
                    No academic calendars uploaded yet. Add one using the form on the left.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
