@extends('layouts.admin')

@section('title', 'Admin - Our Facilities Management')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Our Facilities Management</h1>
            <p class="text-slate-500 text-sm mt-1">Manage dynamic facility accordion sections displayed on the Our Facilities page</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('public.ourFacilities.index') }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-sm hover:bg-slate-50 transition">
                <span>View Public Page &rarr;</span>
            </a>
            <a href="{{ route('admin.ourFacilities.create') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                <span>+ Add Facility Section</span>
            </a>
        </div>
    </div>

    @include('partials.admin_alerts')

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase w-20">Order</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Facility Title &amp; Content Summary</th>
                        <th class="px-5 py-3.5 text-center text-xs font-semibold text-slate-500 uppercase">Bullet Points</th>
                        <th class="px-5 py-3.5 text-center text-xs font-semibold text-slate-500 uppercase">Status</th>
                        <th class="px-5 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($accordions as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4 font-mono font-bold text-slate-700">
                                #{{ $item->display_order }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    @if($item->image_path)
                                        <img src="{{ asset($item->image_path) }}" alt="{{ $item->title }}"
                                             class="w-12 h-12 rounded-lg object-cover border border-slate-200 flex-shrink-0">
                                    @endif
                                    <div>
                                        <span class="font-bold text-slate-900">{{ $item->title }}</span>
                                        @if($item->description)
                                            <p class="text-xs text-slate-500 mt-0.5 line-clamp-1">
                                                {{ \Illuminate\Support\Str::limit(strip_tags($item->description), 110) }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @php $ptCount = is_array($item->bullet_points) ? count($item->bullet_points) : 0; @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                    {{ $ptCount }} point(s)
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $item->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $item->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.ourFacilities.edit', $item) }}"
                                   class="px-3 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-semibold">
                                    Edit
                                </a>
                                <form action="{{ route('admin.ourFacilities.destroy', $item) }}" method="POST" class="inline"
                                      data-loader-text="Deleting facility section..."
                                      onsubmit="return confirm('Delete facility section {{ addslashes($item->title) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1.5 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg text-xs font-semibold">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                No facility sections found. Click "+ Add Facility Section" to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
