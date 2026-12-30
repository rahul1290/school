@extends('layouts.admin')

@section('title', 'Admin - Downloads Management')

@section('content')
<div>
    @include('admin.gallery._tabs')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Add / Edit Download Form -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">
                {{ $editingDownload ? 'Edit Document' : 'Add Downloadable Document' }}
            </h2>

            <form action="{{ $editingDownload ? route('admin.gallery.downloads.update', $editingDownload) : route('admin.gallery.downloads.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  data-loader-text="{{ $editingDownload ? 'Updating document...' : 'Uploading document...' }}"
                  class="space-y-4">
                @csrf
                @if($editingDownload)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Document Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required
                           value="{{ old('title', $editingDownload ? $editingDownload->title : '') }}"
                           placeholder="e.g. School Prospectus 2026-27"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Description</label>
                    <input type="text" name="description"
                           value="{{ old('description', $editingDownload ? $editingDownload->description : '') }}"
                           placeholder="e.g. Complete information about our school"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Document File {{ $editingDownload ? '(Leave empty to keep existing)' : '*' }}
                    </label>
                    <input type="file" name="file" {{ $editingDownload ? '' : 'required' }}
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp"
                           class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="text-[11px] text-slate-500 mt-1">PDF, Word, Excel, or Image (max 15MB). File size is detected automatically.</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Updated Label</label>
                        <input type="text" name="updated_label"
                               value="{{ old('updated_label', $editingDownload ? $editingDownload->updated_label : 'Updated: ' . now()->format('F Y')) }}"
                               placeholder="Updated: April 2026"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Display Order</label>
                        <input type="number" min="0" name="display_order"
                               value="{{ old('display_order', $editingDownload ? $editingDownload->display_order : ($downloads->count() + 1)) }}"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $editingDownload ? ($editingDownload->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}
                               class="h-4 w-4 text-indigo-600 border-slate-300 rounded">
                        <span>Active (Visible in Downloads section)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    @if($editingDownload)
                        <a href="{{ route('admin.gallery.downloads.index') }}"
                           class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
                            Cancel
                        </a>
                    @endif
                    <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        {{ $editingDownload ? 'Update Document' : 'Upload Document' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Existing Downloads List -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900 font-['Outfit']">
                    Downloadable Documents ({{ $downloads->count() }})
                </h2>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($downloads as $doc)
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50/60">
                        <div class="flex items-start gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-extrabold text-xs flex items-center justify-center flex-shrink-0">
                                {{ strtoupper($doc->file_type ?: 'PDF') }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-slate-900 text-sm">{{ $doc->title }}</span>
                                    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full {{ $doc->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                        #{{ $doc->display_order }} &bull; {{ $doc->is_active ? 'Active' : 'Hidden' }}
                                    </span>
                                </div>
                                @if($doc->description)
                                    <p class="text-xs text-slate-600 mt-0.5">{{ $doc->description }}</p>
                                @endif
                                <p class="text-[11px] text-slate-400 mt-1">
                                    {{ strtoupper($doc->file_type) }} &bull; {{ $doc->file_size_label ?: 'File' }} &bull; {{ $doc->updated_label }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-shrink-0">
                            <a href="{{ asset($doc->file_path) }}" target="_blank"
                               class="px-3 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 rounded-lg text-xs font-semibold">
                                View
                            </a>
                            <a href="{{ route('admin.gallery.downloads.index', ['edit' => $doc->id]) }}"
                               class="px-3 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-semibold">
                                Edit
                            </a>
                            <form action="{{ route('admin.gallery.downloads.destroy', $doc) }}" method="POST"
                                  data-loader-text="Deleting document..."
                                  onsubmit="return confirm('Delete document {{ addslashes($doc->title) }}?');">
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
                    <div class="p-10 text-center text-slate-500 text-sm">
                        No documents uploaded yet. Upload school prospectus, notices, forms, syllabus, fee structure, or holiday lists using the form on the left.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
