@extends('layouts.admin')

@section('title', 'Admin - Academic Carousel')

@section('content')
<div>
    @include('admin.academics._tabs')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Add / Edit Slide Form -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">
                {{ $editingSlide ? 'Edit Carousel Slide' : 'Add New Carousel Slide' }}
            </h2>

            <form action="{{ $editingSlide ? route('admin.academics.slides.update', $editingSlide) : route('admin.academics.slides.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  data-loader-text="{{ $editingSlide ? 'Updating slide...' : 'Adding slide...' }}"
                  class="space-y-4">
                @csrf
                @if($editingSlide)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Slide Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required
                           value="{{ old('title', $editingSlide ? $editingSlide->title : '') }}"
                           placeholder="e.g. Academic Excellence"
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Description</label>
                    <textarea name="description" rows="3"
                              placeholder="Short slide summary..."
                              class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">{{ old('description', $editingSlide ? $editingSlide->description : '') }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Slide Image {!! $editingSlide ? '<span class="text-xs font-normal text-slate-400">(Leave blank to keep current)</span>' : '<span class="text-red-500">*</span>' !!}
                    </label>
                    <input type="file" name="image" accept="image/*" {{ $editingSlide ? '' : 'required' }}
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    @if($editingSlide && $editingSlide->image_path)
                        <img src="{{ asset($editingSlide->image_path) }}" alt="{{ $editingSlide->title }}"
                             class="mt-2 h-24 w-full object-cover rounded-xl border border-slate-200">
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Button Text (Optional)</label>
                        <input type="text" name="button_text"
                               value="{{ old('button_text', $editingSlide ? $editingSlide->button_text : '') }}"
                               placeholder="e.g. Learn More"
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Display Order</label>
                        <input type="number" min="0" name="display_order"
                               value="{{ old('display_order', $editingSlide ? $editingSlide->display_order : ($slides->count() + 1)) }}"
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Button Link / URL (Optional)</label>
                    <input type="text" name="button_url"
                           value="{{ old('button_url', $editingSlide ? $editingSlide->button_url : '') }}"
                           placeholder="e.g. /admission or https://..."
                           class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $editingSlide ? ($editingSlide->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}
                               class="h-4 w-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500">
                        <span>Active (Visible on website)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    @if($editingSlide)
                        <a href="{{ route('admin.academics.slides.index') }}"
                           class="px-4 py-2 bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-200">
                            Cancel
                        </a>
                    @endif
                    <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        {{ $editingSlide ? 'Update Slide' : 'Add Slide' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Existing Slides List -->
        <div class="lg:col-span-2 space-y-4">
            @forelse($slides as $slide)
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 flex flex-col sm:flex-row gap-4 items-start sm:items-center">
                    @if($slide->image_path)
                        <img src="{{ asset($slide->image_path) }}" alt="{{ $slide->title }}"
                             class="w-full sm:w-44 h-28 object-cover rounded-xl border border-slate-200 flex-shrink-0">
                    @endif
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-mono font-bold">
                                Order #{{ $slide->display_order }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $slide->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $slide->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 font-['Outfit']">{{ $slide->title }}</h3>
                        @if($slide->description)
                            <p class="text-xs text-slate-600 mt-1 line-clamp-2">{{ $slide->description }}</p>
                        @endif
                        @if($slide->button_text)
                            <p class="text-xs text-indigo-600 mt-1.5 font-medium">
                                Button: <strong>{{ $slide->button_text }}</strong> &rarr; {{ $slide->button_url ?: '#' }}
                            </p>
                        @endif
                    </div>
                    <div class="flex sm:flex-col items-center sm:items-end gap-2 flex-shrink-0">
                        <a href="{{ route('admin.academics.slides.index', ['edit' => $slide->id]) }}"
                           class="px-3 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-semibold">
                            Edit
                        </a>
                        <form action="{{ route('admin.academics.slides.destroy', $slide) }}" method="POST"
                              data-loader-text="Deleting slide..."
                              onsubmit="return confirm('Delete carousel slide {{ addslashes($slide->title) }}?');">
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
                    No carousel slides configured yet. Add one using the form on the left.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
