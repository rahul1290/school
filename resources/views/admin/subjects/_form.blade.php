@php
    $selectedIds = old('class_ids', $selectedClassIds ?? (request()->filled('class_id') ? [(int) request('class_id')] : []));
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2">
            <label class="block text-sm font-semibold text-slate-700 mb-1">Subject Name <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $subject->name ?? '') }}" required
                   placeholder="e.g. Mathematics, English, Science"
                   class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Subject Code <span class="text-slate-400 font-normal">(Optional)</span></label>
            <input type="text" name="code" value="{{ old('code', $subject->code ?? '') }}"
                   placeholder="e.g. MATH-101"
                   class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 uppercase">
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2">
            <label class="block text-sm font-semibold text-slate-700 mb-1">Description <span class="text-slate-400 font-normal">(Optional)</span></label>
            <textarea name="description" rows="3" placeholder="Brief syllabus notes or subject details"
                      class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500">{{ old('description', $subject->description ?? '') }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Status <span class="text-red-500">*</span></label>
            <select name="status" required class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 bg-white">
                <option value="Active" {{ old('status', $subject->status ?? 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                <option value="Inactive" {{ old('status', $subject->status ?? 'Active') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
    </div>

    <div>
        <div class="flex items-center justify-between mb-2">
            <label class="block text-sm font-semibold text-slate-700">Assign to Class(es) <span class="text-red-500">*</span></label>
            <div class="flex gap-3 text-xs font-semibold">
                <button type="button" onclick="document.querySelectorAll('.class-checkbox').forEach(cb => cb.checked = true)" class="text-indigo-600 hover:text-indigo-800">Select All</button>
                <button type="button" onclick="document.querySelectorAll('.class-checkbox').forEach(cb => cb.checked = false)" class="text-slate-500 hover:text-slate-700">Clear All</button>
            </div>
        </div>
        <p class="text-xs text-slate-500 mb-3">Select one or multiple classes where this subject is taught. Duplicate subject names in the same class are automatically prevented.</p>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
            @foreach($classes as $cls)
                <label class="flex items-center gap-2.5 p-3 border border-slate-200 rounded-xl hover:bg-indigo-50/40 cursor-pointer transition">
                    <input type="checkbox" name="class_ids[]" value="{{ $cls->id }}"
                           class="class-checkbox h-4 w-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500"
                           {{ in_array($cls->id, $selectedIds) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-slate-700">{{ $cls->name }}</span>
                </label>
            @endforeach
        </div>
    </div>
</div>
