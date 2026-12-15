<div class="flex flex-wrap gap-2 mb-6 border-b border-slate-200 pb-3 print:hidden">
    <a href="{{ route('admin.results.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.results.index') || request()->routeIs('admin.results.marksheet') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        Class & Exam Results
    </a>
    <a href="{{ route('admin.results.subjectWise') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.results.subjectWise') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        Subject-wise Marks
    </a>
    <a href="{{ route('admin.results.studentHistory') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.results.studentHistory') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        Student Historical Results
    </a>
    <a href="{{ route('admin.grading-rules.index') }}"
       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.grading-rules.*') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
        Grading Rules
    </a>
</div>
