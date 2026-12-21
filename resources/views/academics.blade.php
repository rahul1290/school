@extends('layouts.app')

@section('title', 'Academics - Gyanoday Vidya Niketan')

@section('content')
<div x-data="academicsPage()" x-init="init()" class="bg-slate-50 min-h-screen pb-16">
    <!-- Website Signature Header Banner (Consistent with About Us, Results & Toppers) -->
    <section class="bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-950 pt-14 pb-20 sm:pt-16 sm:pb-24 px-4 md:px-8 text-center relative overflow-hidden">
        <!-- Logo Watermark Pattern -->
        <div class="absolute inset-0 z-0 opacity-[0.06] pointer-events-none"
             style="background-image: url('{{ asset('images/logo.png') }}'); background-repeat: repeat; background-size: 70px 70px;"></div>
        <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-white opacity-5 blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 -ml-16 -mb-16 w-48 h-48 rounded-full bg-orange-500 opacity-10 blur-2xl pointer-events-none"></div>

        <div class="max-w-4xl mx-auto relative z-10">
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 border border-white/15 text-orange-200 text-xs font-semibold uppercase tracking-wider mb-3">
                Academic Framework &bull; CGBSE
            </span>
            <h1 class="text-4xl md:text-5xl font-extrabold text-white font-['Outfit'] tracking-tight">
                Academics
            </h1>
            <p class="mt-3 text-slate-200 text-sm sm:text-base max-w-2xl mx-auto">
                Nursery to Class 8 &mdash; Explore our board curriculum, classes offered, syllabus, teaching methods, assessments, and academic calendar.
            </p>
            <div class="w-24 h-1 bg-amber-500 mx-auto mt-6 rounded-full"></div>
        </div>
    </section>

    <!-- Main Left-Right Split Layout -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-10 relative z-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            <!-- Left Sticky Column (Quick Topic Navigation + Info) -->
            <aside class="hidden lg:block lg:col-span-4 sticky top-6 space-y-5">
                <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900 font-['Outfit'] uppercase tracking-wider">Academic Sections</h2>
                            <p class="text-[11px] text-slate-500" x-text="accordions.length + ' topic(s)'"></p>
                        </div>
                        <div class="flex items-center gap-1.5 text-xs">
                            <button type="button" @click="expandAll()" class="text-indigo-600 hover:text-indigo-800 font-bold cursor-pointer">Expand All</button>
                            <span class="text-slate-300">|</span>
                            <button type="button" @click="collapseAll()" class="text-slate-500 hover:text-slate-800 font-semibold cursor-pointer">Collapse</button>
                        </div>
                    </div>

                    <ul class="p-3 space-y-1">
                        <template x-for="(item, idx) in accordions" :key="'nav-' + item.id">
                            <li>
                                <button type="button"
                                        @click="openAndScroll(item.id)"
                                        class="w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold flex items-center gap-3 transition-all cursor-pointer"
                                        :class="isOpen(item.id) ? 'bg-gradient-to-r from-orange-500 to-red-500 text-white shadow-sm' : 'text-slate-700 hover:bg-indigo-50 hover:text-indigo-700'">
                                    <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-md flex-shrink-0"
                                          :class="isOpen(item.id) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
                                          x-text="String(idx + 1).padStart(2, '0')"></span>
                                    <span class="truncate" x-text="item.title"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>

                <!-- Quick Links Card (Matching School Slate/Indigo Theme) -->
                <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-6 text-white shadow-lg">
                    <h3 class="text-lg font-extrabold font-['Outfit']">Admissions &amp; Results</h3>
                    <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                        Apply online for admission from Nursery to Class 8 or view published examination results.
                    </p>
                    <div class="mt-4 flex flex-col gap-2.5">
                        <a href="{{ url('/admission') }}"
                           class="w-full text-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white text-xs font-bold shadow-md transition">
                            Apply for Admission &rarr;
                        </a>
                        <a href="{{ route('public.results.index') }}"
                           class="w-full text-center px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white text-xs font-semibold transition">
                            View Exam Results
                        </a>
                    </div>
                </div>
            </aside>

            <!-- Right Main Accordion Column -->
            <div class="lg:col-span-8">
                <!-- Mobile Controls Bar -->
                <div class="flex lg:hidden items-center justify-between bg-white rounded-xl border border-slate-200 px-4 py-3 mb-4 shadow-sm">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-600">
                        Academic Sections (<span x-text="accordions.length"></span>)
                    </span>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" @click="expandAll()" class="text-indigo-600 font-bold">Expand All</button>
                        <span class="text-slate-300">|</span>
                        <button type="button" @click="collapseAll()" class="text-slate-500 font-semibold">Collapse</button>
                    </div>
                </div>

                <div x-show="loading" class="text-center py-6 text-sm text-slate-500" style="display: none;">
                    Loading academic details...
                </div>

                <!-- Unified Accordion Panel -->
                <div class="bg-white rounded-2xl shadow-lg border border-slate-200 divide-y divide-slate-200 overflow-hidden">
                    <template x-for="(item, idx) in accordions" :key="item.id">
                        <div :id="'accordion-item-' + item.id" class="transition-colors"
                             :class="isOpen(item.id) ? 'bg-indigo-50/15' : 'bg-white'">

                            <!-- Accordion Heading Button -->
                            <button type="button"
                                    @click="toggle(item.id)"
                                    :aria-expanded="isOpen(item.id)"
                                    class="w-full px-5 sm:px-7 py-4 sm:py-5 flex items-center justify-between gap-4 text-left transition-colors cursor-pointer"
                                    :class="isOpen(item.id) ? 'bg-indigo-50/60' : 'hover:bg-slate-50'">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <span class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-extrabold font-mono flex-shrink-0 transition-colors"
                                          :class="isOpen(item.id) ? 'bg-indigo-600 text-white shadow-sm' : 'bg-indigo-50 text-indigo-700'"
                                          x-text="String(idx + 1).padStart(2, '0')"></span>
                                    <div class="min-w-0">
                                        <h2 class="text-base sm:text-lg font-extrabold font-['Outfit'] transition-colors"
                                            :class="isOpen(item.id) ? 'text-indigo-950' : 'text-slate-800'"
                                            x-text="item.title"></h2>
                                        <p class="text-xs text-slate-500 mt-0.5" x-show="!isOpen(item.id)">
                                            <template x-if="item.bullet_points && item.bullet_points.length > 0">
                                                <span x-text="(item.bullet_title ? item.bullet_title.replace(/:$/, '') + ' • ' : '') + item.bullet_points.length + ' points'"></span>
                                            </template>
                                            <template x-if="item.is_calendar_section">
                                                <span x-text="calendars.length > 0 ? (calendars.length + ' downloadable calendar(s)') : 'View academic calendar schedule'"></span>
                                            </template>
                                        </p>
                                    </div>
                                </div>

                                <span class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 transition-all border"
                                      :class="isOpen(item.id) ? 'bg-orange-500 border-orange-500 text-white shadow-sm' : 'bg-white border-slate-200 text-slate-600'">
                                    <svg x-show="!isOpen(item.id)" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v14M5 12h14"></path>
                                    </svg>
                                    <svg x-show="isOpen(item.id)" style="display: none;" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 12h14"></path>
                                    </svg>
                                </span>
                            </button>

                            <!-- Accordion Body -->
                            <div x-show="isOpen(item.id)"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100"
                                 x-transition:leave-end="opacity-0"
                                 class="px-5 sm:px-7 pb-6 pt-3 sm:pl-[4.75rem] space-y-4 text-slate-700 text-sm sm:text-base leading-relaxed border-t border-slate-100 bg-white">

                                <!-- Supporting Image (Optional) -->
                                <template x-if="item.image_url">
                                    <div class="rounded-xl overflow-hidden border border-slate-200 max-h-72 bg-slate-50">
                                        <img :src="item.image_url" :alt="item.title" class="w-full h-full max-h-72 object-cover">
                                    </div>
                                </template>

                                <!-- Description Paragraphs -->
                                <template x-if="item.description">
                                    <div class="academic-rich-text text-slate-700 leading-7" x-html="item.description"></div>
                                </template>

                                <!-- Styled Bullet List -->
                                <template x-if="item.bullet_points && item.bullet_points.length > 0">
                                    <div class="bg-slate-50 rounded-xl border border-slate-200 p-4 sm:p-5">
                                        <p x-show="item.bullet_title"
                                           class="font-bold text-indigo-950 text-sm sm:text-base mb-3 font-['Outfit']"
                                           x-text="item.bullet_title"></p>
                                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <template x-for="(point, pIdx) in item.bullet_points" :key="pIdx">
                                                <li class="flex items-start gap-2.5 text-sm text-slate-700">
                                                    <span class="mt-1.5 w-2 h-2 rounded-full bg-orange-500 flex-shrink-0"></span>
                                                    <span class="font-medium leading-snug" x-text="point"></span>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>

                                <!-- Academic Calendars inside Calendar Accordion -->
                                <template x-if="item.is_calendar_section">
                                    <div class="pt-1 space-y-3">
                                        <template x-if="calendars.length === 0">
                                            <div class="bg-slate-50 border border-dashed border-slate-300 rounded-xl p-5 text-center text-sm text-slate-500">
                                                No academic calendar documents have been published yet.
                                            </div>
                                        </template>

                                        <template x-for="cal in calendars" :key="cal.id">
                                            <div class="bg-slate-50 hover:bg-indigo-50/40 border border-slate-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors">
                                                <div class="flex items-start gap-3.5 min-w-0">
                                                    <template x-if="cal.document_type === 'image' && cal.document_url">
                                                        <img :src="cal.document_url" :alt="cal.title"
                                                             class="w-14 h-14 rounded-xl object-cover border border-slate-200 flex-shrink-0">
                                                    </template>
                                                    <template x-if="cal.document_type !== 'image'">
                                                        <div class="w-12 h-12 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 font-extrabold text-xs flex items-center justify-center flex-shrink-0"
                                                             x-text="(cal.document_type || 'PDF').toUpperCase()"></div>
                                                    </template>
                                                    <div class="min-w-0">
                                                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-xs font-bold mb-1"
                                                              x-text="cal.academic_year"></span>
                                                        <h4 class="font-bold text-slate-900 text-sm sm:text-base font-['Outfit']" x-text="cal.title"></h4>
                                                        <p x-show="cal.description" class="text-xs text-slate-600 mt-0.5" x-text="cal.description"></p>
                                                    </div>
                                                </div>

                                                <template x-if="cal.document_url">
                                                    <div class="flex items-center gap-2 flex-shrink-0">
                                                        <a :href="cal.document_url" target="_blank"
                                                           class="inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-600 hover:text-white shadow-sm transition">
                                                            View
                                                        </a>
                                                        <a :href="cal.download_url"
                                                           class="inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition">
                                                            Download
                                                        </a>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="!loading && accordions.length === 0">
                        <div class="p-10 text-center text-slate-500">
                            Academic information will be updated soon.
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
    .academic-rich-text p { margin-bottom: 0.65rem; }
    .academic-rich-text p:last-child { margin-bottom: 0; }
    .academic-rich-text ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
    .academic-rich-text ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
    .academic-rich-text strong { font-weight: 700; color: #0f172a; }
</style>

<script>
    const __ACADEMICS_INITIAL__ = @json($initialPayload);
    const __ACADEMICS_API_URL__ = @json($apiUrl, JSON_UNESCAPED_SLASHES);

    function academicsPage() {
        const initialPayload = __ACADEMICS_INITIAL__;
        const apiUrl = __ACADEMICS_API_URL__;
        const initialAccordions = Array.isArray(initialPayload && initialPayload.accordions) ? initialPayload.accordions : [];
        return {
            loading: false,
            accordions: initialAccordions,
            calendars: Array.isArray(initialPayload && initialPayload.calendars) ? initialPayload.calendars : [],
            openIds: initialAccordions.length > 0 ? [initialAccordions[0].id] : [],

            init() {
                this.refreshFromApi();
            },

            async refreshFromApi() {
                try {
                    const res = await fetch(apiUrl, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const json = await res.json();
                    const data = json.data || {};
                    if (Array.isArray(data.accordions)) {
                        this.accordions = data.accordions;
                        if (this.openIds.length === 0 && this.accordions.length > 0) {
                            this.openIds = [this.accordions[0].id];
                        }
                    }
                    if (Array.isArray(data.calendars)) {
                        this.calendars = data.calendars;
                    }
                } catch (err) {
                    // Keep initial payload if network fetch fails
                }
            },

            isOpen(id) {
                return this.openIds.indexOf(id) !== -1;
            },

            toggle(id) {
                if (this.isOpen(id)) {
                    this.openIds = this.openIds.filter(function (openId) { return openId !== id; });
                } else {
                    this.openIds.push(id);
                }
            },

            openAndScroll(id) {
                if (!this.isOpen(id)) {
                    this.openIds.push(id);
                }
                this.$nextTick(function () {
                    const el = document.getElementById('accordion-item-' + id);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            },

            expandAll() {
                this.openIds = this.accordions.map(function (item) { return item.id; });
            },

            collapseAll() {
                this.openIds = [];
            }
        };
    }
</script>
@endsection
