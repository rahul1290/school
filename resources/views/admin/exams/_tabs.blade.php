<div class="flex flex-wrap gap-2 mb-6 border-b border-slate-200 pb-3 print:hidden">
    <a href="{{ route('admin.exams.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.exams.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        Examinations
    </a>
    <a href="{{ route('admin.exam-types.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.exam-types.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        Exam Types
    </a>
    <a href="{{ route('admin.sessions.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.sessions.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        Academic Sessions & Enrollments
    </a>
</div>
