@extends('layouts.admin')

@section('title', 'Admin - Exam Types')

@section('content')
<div x-data="{ editingId: null, editData: { name: '', code: '', description: '', allow_multiple: false, status: 'Active' } }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Exam Management</h1>
            <p class="text-slate-500 text-sm mt-1">Configure default and custom examination types</p>
        </div>
    </div>

    @include('admin.exams._tabs')
    @include('partials.admin_alerts')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Create / Edit Form -->
        <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6 h-fit">
            <h2 class="text-lg font-bold text-slate-800 font-['Outfit'] mb-4" x-text="editingId ? 'Edit Exam Type' : 'Add New Exam Type'">Add New Exam Type</h2>

            <form :action="editingId ? '{{ url('/admin/exam-types') }}/' + editingId : '{{ route('admin.exam-types.store') }}'" method="POST" class="space-y-4">
                @csrf
                <template x-if="editingId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Exam Type Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" x-model="editData.name" required placeholder="e.g. Unit Test, Monthly Test, Practical"
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Code <span class="text-slate-400 font-normal">(Optional)</span></label>
                    <input type="text" name="code" x-model="editData.code" placeholder="e.g. UNIT_TEST"
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 text-sm uppercase">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Description</label>
                    <textarea name="description" x-model="editData.description" rows="2" placeholder="Optional notes"
                              class="w-full px-3.5 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 text-sm"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" x-model="editData.status" class="w-full px-3.5 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 bg-white text-sm">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>

                <label class="flex items-start gap-2.5 p-3 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer">
                    <input type="hidden" name="allow_multiple" value="0">
                    <input type="checkbox" name="allow_multiple" value="1" x-model="editData.allow_multiple"
                           class="mt-0.5 h-4 w-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <div>
                        <span class="block text-sm font-semibold text-slate-800">Allow multiple instances per session & class</span>
                        <span class="block text-xs text-slate-500">Enable for Unit Tests, Class Tests, or Monthly Tests. Keep unchecked for Quarterly, Half-Yearly, and Annual exams.</span>
                    </div>
                </label>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white font-semibold py-2.5 px-4 rounded-xl hover:bg-indigo-700 transition text-sm"
                            x-text="editingId ? 'Update Exam Type' : 'Create Exam Type'">
                        Create Exam Type
                    </button>
                    <button type="button" x-show="editingId"
                            @click="editingId = null; editData = { name: '', code: '', description: '', allow_multiple: false, status: 'Active' }"
                            class="px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl hover:bg-slate-200 transition text-sm">
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Exam Types List -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-4">
                <form action="{{ route('admin.exam-types.index') }}" method="GET" class="flex flex-wrap gap-3 items-end">
                    <div class="flex-1 min-w-[180px]">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search exam type..."
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                        <select name="status" class="px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                            <option value="">All</option>
                            <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
                            <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700">Filter</button>
                    <a href="{{ route('admin.exam-types.index') }}" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-lg text-sm font-semibold hover:bg-slate-200">Clear</a>
                </form>
            </div>

            <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Exam Type</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Multiple / Session</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Exams</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($examTypes as $type)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold text-slate-900">{{ $type->name }}</span>
                                        @if($type->code)
                                            <span class="text-xs font-mono bg-slate-100 text-slate-600 px-2 py-0.5 rounded">{{ $type->code }}</span>
                                        @endif
                                    </div>
                                    @if($type->description)
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $type->description }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs font-semibold">
                                    @if($type->allow_multiple)
                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700">Allowed</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600">Single / Session & Class</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">{{ $type->exams_count }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $type->status === 'Active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $type->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                    <button type="button"
                                            @click="editingId = {{ $type->id }}; editData = { name: @js($type->name), code: @js($type->code ?? ''), description: @js($type->description ?? ''), allow_multiple: {{ $type->allow_multiple ? 'true' : 'false' }}, status: @js($type->status) }"
                                            class="text-indigo-600 hover:text-indigo-900 font-semibold">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.exam-types.destroy', $type) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Delete exam type {{ addslashes($type->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900 font-semibold">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-400">No exam types found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $examTypes->links() }}</div>
        </div>
    </div>
</div>
@endsection
