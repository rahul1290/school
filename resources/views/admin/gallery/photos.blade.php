@extends('layouts.admin')

@section('title', 'Admin - Upload & Manage Gallery Photos')

@section('content')
<div>
    @include('admin.gallery._tabs')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Upload / Edit Photo Panel -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            @if($editingPhoto)
                <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">
                    Edit Photo Details
                </h2>

                <form action="{{ route('admin.gallery.photos.update', $editingPhoto) }}"
                      method="POST"
                      enctype="multipart/form-data"
                      data-loader-text="Updating photo..."
                      class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Album <span class="text-red-500">*</span></label>
                        <select name="gallery_album_id" required
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                            @foreach($albums as $album)
                                <option value="{{ $album->id }}" {{ (int) old('gallery_album_id', $editingPhoto->gallery_album_id) === $album->id ? 'selected' : '' }}>
                                    {{ $album->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Title (Optional)</label>
                        <input type="text" name="title"
                               value="{{ old('title', $editingPhoto->title) }}"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Caption (Optional)</label>
                        <textarea name="caption" rows="2"
                                  class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm">{{ old('caption', $editingPhoto->caption) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Replace Photo (Optional)</label>
                        <input type="file" name="image" accept="image/*"
                               class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700">
                    </div>

                    <div class="grid grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Display Order</label>
                            <input type="number" min="0" name="display_order"
                                   value="{{ old('display_order', $editingPhoto->display_order) }}"
                                   class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm">
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 mt-5 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1"
                                   {{ old('is_active', $editingPhoto->is_active ? '1' : '0') == '1' ? 'checked' : '' }}
                                   class="h-4 w-4 text-indigo-600 border-slate-300 rounded">
                            <span>Active</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('admin.gallery.photos.index', ['album_id' => $selectedAlbumId]) }}"
                           class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
                            Cancel
                        </a>
                        <button type="submit"
                                class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm">
                            Save Changes
                        </button>
                    </div>
                </form>
            @else
                <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">
                    Upload Photos (Bulk Supported)
                </h2>

                <form action="{{ route('admin.gallery.photos.store') }}"
                      method="POST"
                      enctype="multipart/form-data"
                      data-loader-text="Uploading photos..."
                      class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Select Album <span class="text-red-500">*</span></label>
                        <select name="gallery_album_id" required
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                            @foreach($albums as $album)
                                <option value="{{ $album->id }}" {{ (int) old('gallery_album_id', $selectedAlbumId) === $album->id ? 'selected' : '' }}>
                                    {{ $album->icon }} {{ $album->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Select One or More Photos <span class="text-red-500">*</span></label>
                        <input type="file" name="photos[]" multiple required accept="image/*"
                               class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        <p class="text-[11px] text-slate-500 mt-1">Hold Ctrl/Shift to select multiple JPG, PNG, or WEBP photos (max 5MB each).</p>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Title Prefix (Optional)</label>
                        <input type="text" name="title"
                               value="{{ old('title') }}"
                               placeholder="e.g. Annual Sports Day"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Caption (Optional)</label>
                        <textarea name="caption" rows="2"
                                  placeholder="Event description..."
                                  class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm">{{ old('caption') }}</textarea>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" checked
                                   class="h-4 w-4 text-indigo-600 border-slate-300 rounded">
                            <span>Publish immediately</span>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        Upload Selected Photos
                    </button>
                </form>
            @endif
        </div>

        <!-- Uploaded Photos Grid -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-slate-900 font-['Outfit']">
                    Photos ({{ $photos->count() }})
                </h2>

                <form method="GET" action="{{ route('admin.gallery.photos.index') }}" class="flex items-center gap-2">
                    <select name="album_id" onchange="this.form.submit()"
                            class="px-3 py-1.5 border border-slate-300 rounded-xl text-xs font-semibold bg-white">
                        <option value="">All Albums</option>
                        @foreach($albums as $album)
                            <option value="{{ $album->id }}" {{ $selectedAlbumId === $album->id ? 'selected' : '' }}>
                                {{ $album->title }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="p-6 grid grid-cols-2 sm:grid-cols-3 gap-4">
                @forelse($photos as $photo)
                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-white flex flex-col">
                        <div class="aspect-[4/3] bg-slate-100 relative overflow-hidden">
                            <img src="{{ asset($photo->image_path) }}" alt="{{ $photo->title ?: 'Photo' }}"
                                 class="w-full h-full object-cover">
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $photo->is_active ? 'bg-emerald-500 text-white' : 'bg-slate-600 text-white' }}">
                                {{ $photo->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </div>
                        <div class="p-3 flex-1 flex flex-col justify-between">
                            <div>
                                <p class="text-xs font-bold text-indigo-700 truncate">{{ $photo->album ? $photo->album->title : '-' }}</p>
                                @if($photo->title)
                                    <p class="text-xs font-semibold text-slate-800 truncate mt-0.5">{{ $photo->title }}</p>
                                @endif
                            </div>
                            <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                                <a href="{{ route('admin.gallery.photos.index', ['album_id' => $selectedAlbumId, 'edit' => $photo->id]) }}"
                                   class="text-xs font-semibold text-indigo-600 hover:underline">
                                    Edit
                                </a>
                                <form action="{{ route('admin.gallery.photos.destroy', $photo) }}" method="POST"
                                      data-loader-text="Deleting photo..."
                                      onsubmit="return confirm('Delete this photo?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-10 text-center text-slate-500 text-sm">
                        No photos uploaded yet. Use the upload form on the left to add photos.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
