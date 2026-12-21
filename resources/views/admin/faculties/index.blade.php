@extends('layouts.admin')

@section('title', 'Admin - Faculties Management')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Faculties Management</h1>
            <p class="text-slate-500 text-sm mt-1">Manage teachers and staff displayed under the Our Team section on the Faculty page</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('public.faculties.index') }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-sm hover:bg-slate-50 transition">
                <span>View Public Faculty Page &rarr;</span>
            </a>
        </div>
    </div>

    @include('partials.admin_alerts')

    @if($errors->any())
        <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Add / Edit Faculty Form -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">
                {{ $editingFaculty ? 'Edit Faculty Member' : 'Add New Faculty Member' }}
            </h2>

            <form action="{{ $editingFaculty ? route('admin.faculties.update', $editingFaculty) : route('admin.faculties.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  data-loader-text="{{ $editingFaculty ? 'Updating faculty member...' : 'Adding faculty member...' }}"
                  class="space-y-4">
                @csrf
                @if($editingFaculty)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required
                           value="{{ old('name', $editingFaculty ? $editingFaculty->name : '') }}"
                           placeholder="e.g. Mrs. Sunita Sharma"
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Qualification</label>
                    <input type="text" name="qualification"
                           value="{{ old('qualification', $editingFaculty ? $editingFaculty->qualification : '') }}"
                           placeholder="e.g. M.Sc., B.Ed."
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Designation / Subject (Optional)</label>
                    <input type="text" name="designation"
                           value="{{ old('designation', $editingFaculty ? $editingFaculty->designation : '') }}"
                           placeholder="e.g. Mathematics Teacher"
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Photo (Optional)</label>
                    <input type="file" name="photo" accept="image/*"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    @if($editingFaculty && $editingFaculty->photo_path)
                        <div class="mt-2.5 flex items-center gap-3">
                            <img src="{{ asset($editingFaculty->photo_path) }}" alt="{{ $editingFaculty->name }}"
                                 class="w-16 h-16 object-cover rounded-xl border border-slate-200">
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_photo" value="1" class="h-4 w-4 text-rose-600 border-slate-300 rounded">
                                <span>Remove photo</span>
                            </label>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 items-center">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Display Order</label>
                        <input type="number" min="0" name="display_order"
                               value="{{ old('display_order', $editingFaculty ? $editingFaculty->display_order : ($faculties->count() + 1)) }}"
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="pt-4">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1"
                                   {{ old('is_active', $editingFaculty ? ($editingFaculty->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}
                                   class="h-4 w-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500">
                            <span>Active</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    @if($editingFaculty)
                        <a href="{{ route('admin.faculties.index') }}"
                           class="px-4 py-2 bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-200">
                            Cancel
                        </a>
                    @endif
                    <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        {{ $editingFaculty ? 'Update Faculty' : 'Add Faculty' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Existing Faculty Members Grid -->
        <div class="lg:col-span-2">
            @if($faculties->isEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
                    No faculty members added yet. Add your first team member using the form on the left.
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach($faculties as $faculty)
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 flex items-center gap-4">
                            @if($faculty->photo_path)
                                <img src="{{ asset($faculty->photo_path) }}" alt="{{ $faculty->name }}"
                                     class="w-20 h-20 rounded-xl object-cover border border-slate-200 flex-shrink-0">
                            @else
                                <div class="w-20 h-20 rounded-xl bg-indigo-50 text-indigo-700 font-extrabold text-2xl flex items-center justify-center border border-indigo-100 flex-shrink-0">
                                    {{ strtoupper(substr($faculty->name, 0, 1)) }}
                                </div>
                            @endif

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-mono font-bold">
                                        #{{ $faculty->display_order }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $faculty->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $faculty->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                                <h3 class="font-bold text-slate-900 text-base font-['Outfit'] truncate">{{ $faculty->name }}</h3>
                                @if($faculty->qualification)
                                    <p class="text-xs font-semibold text-indigo-700 truncate">{{ $faculty->qualification }}</p>
                                @endif
                                @if($faculty->designation)
                                    <p class="text-xs text-slate-500 truncate">{{ $faculty->designation }}</p>
                                @endif

                                <div class="mt-2.5 flex items-center gap-2">
                                    <a href="{{ route('admin.faculties.index', ['edit' => $faculty->id]) }}"
                                       class="px-2.5 py-1 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-semibold">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.faculties.destroy', $faculty) }}" method="POST" class="inline"
                                          data-loader-text="Removing faculty member..."
                                          onsubmit="return confirm('Remove faculty member {{ addslashes($faculty->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg text-xs font-semibold">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
