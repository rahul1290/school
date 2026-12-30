@extends('layouts.admin')

@section('title', 'Admin - Gallery Videos')

@section('content')
<div>
    @include('admin.gallery._tabs')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Add / Edit Video Form -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">
                {{ $editingVideo ? 'Edit Video' : 'Add YouTube / Event Video' }}
            </h2>

            <form action="{{ $editingVideo ? route('admin.gallery.videos.update', $editingVideo) : route('admin.gallery.videos.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  data-loader-text="{{ $editingVideo ? 'Updating video...' : 'Saving video...' }}"
                  class="space-y-4">
                @csrf
                @if($editingVideo)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Video Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required
                           value="{{ old('title', $editingVideo ? $editingVideo->title : '') }}"
                           placeholder="e.g. Annual Function — Cultural Day Highlights"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">YouTube or Video URL <span class="text-red-500">*</span></label>
                    <input type="url" name="video_url" required
                           value="{{ old('video_url', $editingVideo ? $editingVideo->video_url : '') }}"
                           placeholder="https://www.youtube.com/watch?v=..."
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                    <p class="text-[11px] text-slate-500 mt-1">YouTube thumbnails are fetched automatically unless you upload a custom thumbnail below.</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Duration Badge</label>
                        <input type="text" name="duration_label"
                               value="{{ old('duration_label', $editingVideo ? $editingVideo->duration_label : '') }}"
                               placeholder="e.g. 12:45"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Display Order</label>
                        <input type="number" min="0" name="display_order"
                               value="{{ old('display_order', $editingVideo ? $editingVideo->display_order : ($videos->count() + 1)) }}"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Subtitle / Source Label</label>
                    <input type="text" name="subtitle"
                           value="{{ old('subtitle', $editingVideo ? $editingVideo->subtitle : 'YouTube • Gyanoday Vidya Niketan') }}"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Custom Thumbnail (Optional)</label>
                    <input type="file" name="thumbnail" accept="image/*"
                           class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700">
                    @if($editingVideo && $editingVideo->thumbnail_path)
                        <div class="mt-2 flex items-center gap-3">
                            <img src="{{ asset($editingVideo->thumbnail_path) }}" alt="{{ $editingVideo->title }}"
                                 class="w-20 h-12 rounded-lg object-cover border border-slate-200">
                            <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 font-semibold cursor-pointer">
                                <input type="checkbox" name="remove_thumbnail" value="1" class="rounded border-slate-300">
                                <span>Remove custom thumbnail</span>
                            </label>
                        </div>
                    @endif
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $editingVideo ? ($editingVideo->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}
                               class="h-4 w-4 text-indigo-600 border-slate-300 rounded">
                        <span>Active (Visible on website)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    @if($editingVideo)
                        <a href="{{ route('admin.gallery.videos.index') }}"
                           class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
                            Cancel
                        </a>
                    @endif
                    <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        {{ $editingVideo ? 'Update Video' : 'Add Video' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Existing Videos Grid -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900 font-['Outfit']">
                    Published &amp; Draft Videos ({{ $videos->count() }})
                </h2>
            </div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @forelse($videos as $video)
                    <div class="rounded-2xl border {{ $video->is_active ? 'border-slate-200 bg-white' : 'border-slate-200 bg-slate-50 opacity-75' }} overflow-hidden flex flex-col">
                        <div class="aspect-video bg-slate-900 relative overflow-hidden">
                            @if($video->resolved_thumbnail_url)
                                <img src="{{ $video->resolved_thumbnail_url }}" alt="{{ $video->title }}"
                                     class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-white/60 text-3xl">🎬</div>
                            @endif
                            @if($video->duration_label)
                                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded bg-black/75 text-white text-[11px] font-bold">
                                    {{ $video->duration_label }}
                                </span>
                            @endif
                            <span class="absolute top-2 left-2 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $video->is_active ? 'bg-emerald-500 text-white' : 'bg-slate-600 text-white' }}">
                                #{{ $video->display_order }} &bull; {{ $video->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </div>
                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm font-['Outfit'] line-clamp-2">{{ $video->title }}</h3>
                                <p class="text-xs text-slate-500 mt-1">{{ $video->subtitle }}</p>
                            </div>
                            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <a href="{{ $video->video_url }}" target="_blank" class="text-xs font-semibold text-blue-600 hover:underline">
                                    Open Link &nearr;
                                </a>
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('admin.gallery.videos.index', ['edit' => $video->id]) }}"
                                       class="px-3 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-semibold">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.gallery.videos.destroy', $video) }}" method="POST"
                                          data-loader-text="Deleting video..."
                                          onsubmit="return confirm('Delete video {{ addslashes($video->title) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg text-xs font-semibold">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="sm:col-span-2 py-10 text-center text-slate-500 text-sm">
                        No videos added yet. Use the form on the left to add YouTube or event videos.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
