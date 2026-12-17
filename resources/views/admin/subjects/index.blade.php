@extends('layouts.admin')

@section('title', 'Admin - Subject Management')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Subject Management</h1>
            <p class="text-slate-500 text-sm mt-1">Manage subjects and assign them to specific classes</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.subjects.index', ['view' => 'class_wise']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-sm hover:bg-slate-50 transition-all">
                <span>⇅ Sort Class-wise</span>
            </a>
            <a href="{{ route('admin.subjects.create') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition-all">
                <span>+ Add Subject</span>
            </a>
        </div>
    </div>

    @include('partials.admin_alerts')

    <!-- Filters & View Mode Switch -->
    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-4 mb-6">
        <form action="{{ route('admin.subjects.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Subject name or code"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Class</label>
                <select name="class_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white text-sm">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ request('class_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white text-sm">
                    <option value="">All Statuses</option>
                    <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="w-full bg-indigo-600 text-white font-medium py-2 px-4 rounded-lg hover:bg-indigo-700 transition-colors text-sm">
                    Filter
                </button>
                <a href="{{ route('admin.subjects.index', ['view' => $viewMode]) }}" class="w-full text-center bg-slate-100 text-slate-700 font-medium py-2 px-4 rounded-lg hover:bg-slate-200 transition-colors text-sm">
                    Clear
                </a>
            </div>
            <div class="flex gap-1 bg-slate-100 p-1 rounded-xl">
                <a href="{{ route('admin.subjects.index', array_merge(request()->query(), ['view' => 'table'])) }}"
                   class="flex-1 text-center py-1.5 rounded-lg text-xs font-semibold transition {{ $viewMode !== 'class_wise' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    Table View
                </a>
                <a href="{{ route('admin.subjects.index', array_merge(request()->query(), ['view' => 'class_wise'])) }}"
                   class="flex-1 text-center py-1.5 rounded-lg text-xs font-semibold transition {{ $viewMode === 'class_wise' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    Class-wise
                </a>
            </div>
        </form>
    </div>

    @if($viewMode === 'class_wise')
        <!-- Class-wise Grouped Display with Per-Class Subject Sorting -->
        <div class="mb-4 bg-indigo-50 border border-indigo-200 text-indigo-800 px-4 py-3 rounded-xl text-xs sm:text-sm">
            Use the <strong>&uarr; / &darr;</strong> buttons or enter order numbers to set each class's subject display order (e.g. Class 1: Hindi, English &bull; Class 2: English, Hindi), then click <strong>Save Order</strong>.
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($classWiseSubjects as $cls)
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900 font-['Outfit']">{{ $cls->name }}</h3>
                            <p class="text-xs text-slate-500">{{ $cls->subjects->count() }} subject(s) assigned</p>
                        </div>
                        <a href="{{ route('admin.subjects.create', ['class_id' => $cls->id]) }}"
                           class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-3 py-1.5 rounded-lg">
                            + Assign Subject
                        </a>
                    </div>
                    <form action="{{ route('admin.subjects.reorder') }}" method="POST">
                        @csrf
                        <input type="hidden" name="school_class_id" value="{{ $cls->id }}">
                        @if(request('class_id'))
                            <input type="hidden" name="filter_class_id" value="{{ request('class_id') }}">
                        @endif
                        <div class="divide-y divide-slate-100 sortable-subject-list">
                            @forelse($cls->subjects as $subject)
                                <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/70 sortable-subject-row">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if(!request()->filled('search') && !request()->filled('status') && $cls->subjects->count() > 1)
                                            <div class="flex items-center gap-1 flex-shrink-0">
                                                <button type="button" onclick="moveSubjectRow(this, -1)" title="Move Up"
                                                        class="w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 text-slate-600 hover:text-indigo-700 text-xs font-bold flex items-center justify-center">
                                                    &uarr;
                                                </button>
                                                <button type="button" onclick="moveSubjectRow(this, 1)" title="Move Down"
                                                        class="w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 text-slate-600 hover:text-indigo-700 text-xs font-bold flex items-center justify-center">
                                                    &darr;
                                                </button>
                                                <input type="number" min="1" name="orders[{{ $subject->id }}]"
                                                       value="{{ $loop->iteration }}"
                                                       class="w-12 px-1.5 py-1 text-center text-xs font-bold border border-slate-300 rounded-lg subject-order-input">
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-semibold text-sm text-slate-900">{{ $subject->name }}</span>
                                                @if($subject->code)
                                                    <span class="text-xs font-mono bg-slate-100 text-slate-600 px-2 py-0.5 rounded">{{ $subject->code }}</span>
                                                @endif
                                                <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full {{ $subject->status === 'Active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                                    {{ $subject->status }}
                                                </span>
                                            </div>
                                            @if($subject->description)
                                                <p class="text-xs text-slate-500 mt-0.5 line-clamp-1">{{ $subject->description }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3 text-xs font-semibold flex-shrink-0">
                                        <a href="{{ route('admin.subjects.show', $subject) }}" class="text-slate-600 hover:text-slate-900">View</a>
                                        <a href="{{ route('admin.subjects.edit', $subject) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                    </div>
                                </div>
                            @empty
                                <div class="px-6 py-6 text-center text-sm text-slate-400">
                                    No subjects assigned to {{ $cls->name }}.
                                </div>
                            @endforelse
                        </div>
                        @if(!request()->filled('search') && !request()->filled('status') && $cls->subjects->count() > 1)
                            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end">
                                <button type="submit"
                                        class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
                                    Save {{ $cls->name }} Order
                                </button>
                            </div>
                        @endif
                    </form>
                </div>
            @endforeach
        </div>

        <script>
            function moveSubjectRow(btn, direction) {
                const row = btn.closest('.sortable-subject-row');
                const list = row.closest('.sortable-subject-list');
                if (direction < 0 && row.previousElementSibling) {
                    list.insertBefore(row, row.previousElementSibling);
                } else if (direction > 0 && row.nextElementSibling) {
                    list.insertBefore(row.nextElementSibling, row);
                }
                const inputs = list.querySelectorAll('.subject-order-input');
                inputs.forEach(function (inp, idx) {
                    inp.value = idx + 1;
                });
            }
        </script>
    @else
        <!-- Paginated Table View -->
        <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Subject</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Code</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Assigned Classes</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-200">
                    @forelse($subjects as $subject)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4">
                                <div class="text-sm font-bold text-slate-900">{{ $subject->name }}</div>
                                @if($subject->description)
                                    <div class="text-xs text-slate-500 mt-0.5 max-w-md truncate">{{ $subject->description }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-mono">
                                {{ $subject->code ?: '—' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($subject->classes as $cls)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                            {{ $cls->name }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full {{ $subject->status === 'Active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $subject->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                <a href="{{ route('admin.subjects.show', $subject) }}" class="text-slate-600 hover:text-slate-900">View</a>
                                <a href="{{ route('admin.subjects.edit', $subject) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                <form action="{{ route('admin.subjects.destroy', $subject) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Delete subject {{ addslashes($subject->name) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">
                                No subjects found. Click <strong>+ Add Subject</strong> to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $subjects->links() }}
        </div>
    @endif
</div>
@endsection
