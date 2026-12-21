<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Academics Management</h1>
        <p class="text-slate-500 text-sm mt-1">Manage dynamic academic accordion sections and academic calendars</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('public.academics.index') }}" target="_blank"
           class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-sm hover:bg-slate-50 transition">
            <span>View Public Academics Page &rarr;</span>
        </a>
    </div>
</div>

@include('partials.admin_alerts')

<div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 mb-6">
    <a href="{{ route('admin.academics.accordions.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.academics.accordions.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        Academic Accordions
    </a>
    <a href="{{ route('admin.academics.calendars.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.academics.calendars.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        Academic Calendars
    </a>
</div>
