<nav class="flex-1 space-y-7">
    <div>
        <span class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-widest">Management</span>
        <ul class="mt-3 space-y-1">
            <li>
                <a href="{{ route('admin.admissions.index') }}" 
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.admissions.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">🎓</span>
                    <span>Admissions</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.vacancies.index') }}" 
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.vacancies.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">💼</span>
                    <span>Vacancies &amp; Careers</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.homepage.index') }}" 
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.homepage.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">🏠</span>
                    <span>Homepage Sections</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.pages.index') }}" 
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.pages.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">📚</span>
                    <span>Custom Pages</span>
                </a>
                <ul class="mt-1 ml-4 pl-3 border-l border-slate-700/70 space-y-1">
                    <li>
                        <a href="{{ route('admin.academics.accordions.index') }}"
                           class="group flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.academics.index', 'admin.academics.slides.*', 'admin.academics.accordions.*', 'admin.academics.calendars.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <span class="text-slate-500 font-mono">└─</span>
                            <span>Academics Page</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.ourFacilities.index') }}"
                           class="group flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.ourFacilities.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <span class="text-slate-500 font-mono">└─</span>
                            <span>Our Facilities Page</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.faculties.index') }}"
                           class="group flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.faculties.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <span class="text-slate-500 font-mono">└─</span>
                            <span>Faculties Page</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.gallery.albums.index') }}"
                           class="group flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.gallery.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <span class="text-slate-500 font-mono">└─</span>
                            <span>Gallery &amp; Downloads</span>
                        </a>
                    </li>
                </ul>
            </li>
            <li>
                <a href="{{ route('admin.settings.index') }}" 
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.settings.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">⚙️</span>
                    <span>Settings</span>
                </a>
            </li>
        </ul>
    </div>

    <div>
        <span class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-widest">Academics & Exams</span>
        <ul class="mt-3 space-y-1">
            <li>
                <a href="{{ route('admin.students.index') }}"
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.students.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">🎓</span>
                    <span>Student Management</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.subjects.index') }}"
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.subjects.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">📖</span>
                    <span>Subject Management</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.exams.index') }}"
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.exams.*') || request()->routeIs('admin.exam-types.*') || request()->routeIs('admin.sessions.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">📝</span>
                    <span>Exam Management</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.marks.index') }}"
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.marks.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">✍️</span>
                    <span>Marks Entry</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.results.index') }}"
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.results.*') || request()->routeIs('admin.grading-rules.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-lg">📊</span>
                    <span>Results & Reports</span>
                </a>
            </li>
        </ul>
    </div>

    <div>
        <span class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-widest">Shortcuts</span>
        <ul class="mt-3 space-y-1">
            <li>
                <a href="{{ url('/') }}" target="_blank" 
                   class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-400 hover:bg-slate-800 hover:text-white transition">
                    <span class="text-lg">🌐</span>
                    <span>View Live Website</span>
                </a>
            </li>
        </ul>
    </div>
</nav>

<!-- Sidebar Footer Account / Logout -->
<div class="mt-auto pt-6 border-t border-slate-800">
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" 
                class="flex w-full items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-400 hover:bg-red-950 hover:text-red-250 transition-all border border-transparent hover:border-red-900">
            <span class="text-lg">🚪</span>
            <span>Sign Out</span>
        </button>
    </form>
</div>
