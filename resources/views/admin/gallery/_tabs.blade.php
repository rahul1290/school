<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Gallery &amp; Downloads Management</h1>
        <p class="text-slate-500 text-sm mt-1">Manage photo albums, event photos, school YouTube videos, and downloadable documents</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('public.gallery.index') }}" target="_blank"
           class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-sm hover:bg-slate-50 transition">
            <span>View Public Gallery Page &rarr;</span>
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

<div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 mb-6">
    <a href="{{ route('admin.gallery.albums.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.gallery.albums.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        📁 Photo Albums
    </a>
    <a href="{{ route('admin.gallery.photos.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.gallery.photos.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        🖼️ Upload &amp; Manage Photos
    </a>
    <a href="{{ route('admin.gallery.videos.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.gallery.videos.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        🎬 Videos
    </a>
    <a href="{{ route('admin.gallery.downloads.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.gallery.downloads.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        📥 Downloads (PDF / Docs)
    </a>
</div>
