@extends('layouts.admin')

@section('title', 'Admin - Gallery Photo Albums')

@section('content')
<div>
    @include('admin.gallery._tabs')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Add / Edit Album Form -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">
                {{ $editingAlbum ? 'Edit Photo Album' : 'Add Photo Album' }}
            </h2>

            <form action="{{ $editingAlbum ? route('admin.gallery.albums.update', $editingAlbum) : route('admin.gallery.albums.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  data-loader-text="{{ $editingAlbum ? 'Updating album...' : 'Creating album...' }}"
                  class="space-y-4">
                @csrf
                @if($editingAlbum)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Album Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required
                           value="{{ old('title', $editingAlbum ? $editingAlbum->title : '') }}"
                           placeholder="e.g. School Activities"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Icon / Emoji</label>
                        <input type="text" name="icon"
                               value="{{ old('icon', $editingAlbum ? $editingAlbum->icon : '📷') }}"
                               placeholder="🏫 / 🎭 / 🏃"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Order</label>
                        <input type="number" min="0" name="display_order"
                               value="{{ old('display_order', $editingAlbum ? $editingAlbum->display_order : ($albums->count() + 1)) }}"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Description</label>
                    <textarea name="description" rows="2"
                              placeholder="Short summary for this category..."
                              class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm">{{ old('description', $editingAlbum ? $editingAlbum->description : '') }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Cover Photo {{ $editingAlbum ? '(Leave empty to keep existing)' : '(Optional)' }}
                    </label>
                    <input type="file" name="cover_image" accept="image/*"
                           class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    @if($editingAlbum && $editingAlbum->cover_image_path)
                        <div class="mt-2.5 flex items-center gap-3">
                            <img src="{{ asset($editingAlbum->cover_image_path) }}" alt="{{ $editingAlbum->title }}"
                                 class="w-16 h-12 rounded-lg object-cover border border-slate-200">
                            <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 font-semibold cursor-pointer">
                                <input type="checkbox" name="remove_cover" value="1" class="rounded border-slate-300">
                                <span>Remove cover</span>
                            </label>
                        </div>
                    @endif
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $editingAlbum ? ($editingAlbum->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}
                               class="h-4 w-4 text-indigo-600 border-slate-300 rounded">
                        <span>Active (Visible on website)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    @if($editingAlbum)
                        <a href="{{ route('admin.gallery.albums.index') }}"
                           class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
                            Cancel
                        </a>
                    @endif
                    <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        {{ $editingAlbum ? 'Update Album' : 'Create Album' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Existing Albums Grid -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900 font-['Outfit']">
                    Photo Albums ({{ $albums->count() }})
                </h2>
                <a href="{{ route('admin.gallery.photos.index') }}"
                   class="text-xs font-bold text-indigo-600 hover:underline">
                    Upload Photos &rarr;
                </a>
            </div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @forelse($albums as $album)
                    <div class="rounded-2xl border {{ $album->is_active ? 'border-slate-200 bg-white' : 'border-slate-200 bg-slate-50 opacity-75' }} overflow-hidden flex flex-col">
                        <div class="h-36 bg-slate-100 relative overflow-hidden">
                            @if($album->cover_image_path)
                                <img src="{{ asset($album->cover_image_path) }}" alt="{{ $album->title }}"
                                     class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-4xl bg-indigo-50">
                                    {{ $album->icon ?: '📷' }}
                                </div>
                            @endif
                            <span class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-900/75 text-white">
                                {{ $album->photos_count }} Photo(s)
                            </span>
                            <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $album->is_active ? 'bg-emerald-500 text-white' : 'bg-slate-600 text-white' }}">
                                #{{ $album->display_order }} &bull; {{ $album->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </div>
                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="font-bold text-slate-900 text-base font-['Outfit']">
                                    {{ $album->icon }} {{ $album->title }}
                                </h3>
                                @if($album->description)
                                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $album->description }}</p>
                                @endif
                            </div>
                            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                                <a href="{{ route('admin.gallery.photos.index', ['album_id' => $album->id]) }}"
                                   class="px-3 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg text-xs font-semibold">
                                    Photos ({{ $album->photos_count }})
                                </a>
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('admin.gallery.albums.index', ['edit' => $album->id]) }}"
                                       class="px-3 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-semibold">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.gallery.albums.destroy', $album) }}" method="POST"
                                          data-loader-text="Deleting album..."
                                          onsubmit="return confirm('Delete album {{ addslashes($album->title) }} and all its photos?');">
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
                        No albums created yet. Create an album using the form on the left.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
