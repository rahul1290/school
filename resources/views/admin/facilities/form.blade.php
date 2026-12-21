@extends('layouts.admin')

@section('title', ($accordion->exists ? 'Edit' : 'Add') . ' Facility Section - Admin')

@section('content')
@php
    $initialPoints = old('bullet_points', $accordion->bullet_points ?? []);
    if (! is_array($initialPoints)) {
        $initialPoints = [];
    }
    $initialPoints = array_values($initialPoints);
@endphp
<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">
                {{ $accordion->exists ? 'Edit Facility Section' : 'Create Facility Section' }}
            </h1>
            <p class="text-slate-500 text-sm mt-1">Manage facility heading, formatted description, highlights, and optional photo</p>
        </div>
        <a href="{{ route('admin.ourFacilities.index') }}"
           class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
            &larr; Back to Our Facilities
        </a>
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

    <form action="{{ $accordion->exists ? route('admin.ourFacilities.update', $accordion) : route('admin.ourFacilities.store') }}"
          method="POST"
          enctype="multipart/form-data"
          data-loader-text="{{ $accordion->exists ? 'Updating facility section...' : 'Creating facility section...' }}"
          class="space-y-6">
        @csrf
        @if($accordion->exists)
            @method('PUT')
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Facility Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required
                           value="{{ old('title', $accordion->title) }}"
                           placeholder="e.g. Smart Classrooms"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Display Order</label>
                    <input type="number" min="0" name="display_order"
                           value="{{ old('display_order', $accordion->display_order ?? 0) }}"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Description / Paragraphs</label>
                <p class="text-xs text-slate-500 mb-2">Supports formatted paragraphs, bold text, lists, and HTML source editing.</p>
                <textarea name="description" rows="8"
                          class="ckeditor-enabled w-full px-4 py-2 border border-slate-300 rounded-xl text-sm">{{ old('description', $accordion->description) }}</textarea>
            </div>

            <div class="pt-2">
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', $accordion->is_active ? '1' : '0') == '1' ? 'checked' : '' }}
                           class="h-4 w-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500">
                    <span>Active (Visible on Our Facilities page)</span>
                </label>
            </div>
        </div>

        <!-- Bullet Points Manager -->
        <div x-data="facilityBulletManager(@js($initialPoints))"
             class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-900 font-['Outfit']">Bullet Points / Supporting Highlights</h3>
                    <p class="text-xs text-slate-500">Add, edit, reorder, or remove individual facility highlights.</p>
                </div>
                <button type="button" @click="addPoint()"
                        class="px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl border border-indigo-200">
                    + Add Bullet Point
                </button>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bullet List Heading (Optional)</label>
                <input type="text" name="bullet_title"
                       value="{{ old('bullet_title', $accordion->bullet_title) }}"
                       placeholder="e.g. Facility Highlights:, Key Amenities:"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
            </div>

            <div class="space-y-2.5">
                <template x-for="(point, index) in points" :key="index">
                    <div class="flex items-center gap-2">
                        <span class="w-7 text-xs font-mono font-bold text-slate-400 text-center" x-text="(index + 1) + '.'"></span>
                        <input type="text" name="bullet_points[]" x-model="points[index]"
                               placeholder="Enter highlight point text..."
                               class="flex-1 px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500">
                        <button type="button" @click="movePoint(index, -1)" :disabled="index === 0"
                                class="px-2.5 py-2 rounded-lg border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-100 disabled:opacity-40">
                            &uarr;
                        </button>
                        <button type="button" @click="movePoint(index, 1)" :disabled="index === points.length - 1"
                                class="px-2.5 py-2 rounded-lg border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-100 disabled:opacity-40">
                            &darr;
                        </button>
                        <button type="button" @click="removePoint(index)"
                                class="px-3 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold">
                            Remove
                        </button>
                    </div>
                </template>
                <p x-show="points.length === 0" class="text-xs text-slate-400 italic py-2">
                    No bullet points added yet. Click "+ Add Bullet Point" above if needed.
                </p>
            </div>
        </div>

        <!-- Supporting Image (Optional) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-3">
            <h3 class="text-base font-bold text-slate-900 font-['Outfit']">Supporting Image (Optional)</h3>
            <input type="file" name="image" accept="image/*"
                   class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
            @if($accordion->exists && $accordion->image_path)
                <div class="mt-3 flex flex-col sm:flex-row sm:items-center gap-4">
                    <img src="{{ asset($accordion->image_path) }}" alt="{{ $accordion->title }}"
                         class="w-40 h-24 object-cover rounded-xl border border-slate-200">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-rose-600 cursor-pointer">
                        <input type="checkbox" name="remove_image" value="1" class="h-4 w-4 text-rose-600 border-slate-300 rounded">
                        <span>Remove current image</span>
                    </label>
                </div>
            @endif
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.ourFacilities.index') }}"
               class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl">
                Cancel
            </a>
            <button type="submit"
                    class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                {{ $accordion->exists ? 'Save Facility Changes' : 'Create Facility Section' }}
            </button>
        </div>
    </form>
</div>

<script>
    function facilityBulletManager(initial) {
        return {
            points: Array.isArray(initial) ? initial : [],
            addPoint() {
                this.points.push('');
            },
            removePoint(idx) {
                this.points.splice(idx, 1);
            },
            movePoint(idx, delta) {
                const target = idx + delta;
                if (target < 0 || target >= this.points.length) return;
                const copy = [...this.points];
                const [item] = copy.splice(idx, 1);
                copy.splice(target, 0, item);
                this.points = copy;
            }
        };
    }
</script>
@endsection
