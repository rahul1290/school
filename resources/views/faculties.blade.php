@extends('layouts.app')

@section('title', 'Faculty - Gyanoday Vidya Niketan')

@section('content')
<div x-data="facultyPage()" x-init="init()" class="bg-slate-50 min-h-screen pb-16">
    <!-- Signature School Header Banner -->
    <section class="bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-950 pt-14 pb-20 sm:pt-16 sm:pb-24 px-4 md:px-8 text-center relative overflow-hidden">
        <div class="absolute inset-0 z-0 opacity-[0.06] pointer-events-none"
             style="background-image: url('{{ asset('images/logo.png') }}'); background-repeat: repeat; background-size: 70px 70px;"></div>
        <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-white opacity-5 blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 -ml-16 -mb-16 w-48 h-48 rounded-full bg-orange-500 opacity-10 blur-2xl pointer-events-none"></div>

        <div class="max-w-4xl mx-auto relative z-10">
            <h1 class="text-4xl md:text-5xl font-extrabold text-white font-['Outfit'] tracking-tight">
                Faculty
            </h1>
            <div class="w-24 h-1 bg-amber-500 mx-auto mt-5 rounded-full"></div>
        </div>
    </section>

    <!-- Our Team Grid -->
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 -mt-10 relative z-20">
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 sm:p-10">
            <div class="text-center mb-10">
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 font-['Outfit']">
                    Our Team
                </h2>
                <div class="w-16 h-1 bg-gradient-to-r from-orange-500 to-red-500 mx-auto mt-3 rounded-full"></div>
            </div>

            <template x-if="faculties.length === 0">
                <div class="py-12 text-center text-slate-500 text-sm">
                    Faculty profiles will be updated soon.
                </div>
            </template>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 sm:gap-8">
                <template x-for="member in faculties" :key="member.id">
                    <div class="group bg-slate-50/70 hover:bg-white rounded-2xl border border-slate-200 p-5 text-center shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <!-- Photo Frame (Square / Portrait Card Matching Sketch) -->
                        <div class="mx-auto w-40 h-44 sm:w-44 sm:h-48 rounded-2xl overflow-hidden border-2 border-indigo-100 group-hover:border-orange-400 bg-white shadow-sm mb-4 flex items-center justify-center transition-colors">
                            <template x-if="member.photo_url">
                                <img :src="member.photo_url" :alt="member.name"
                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            </template>
                            <span :class="member.photo_url ? 'hidden' : ''"
                                  class="text-4xl font-extrabold text-indigo-700 font-['Outfit']"
                                  x-text="(member.name || 'F').charAt(0).toUpperCase()"></span>
                        </div>

                        <!-- Name -->
                        <h3 class="text-lg font-extrabold text-slate-900 font-['Outfit'] leading-snug"
                            x-text="member.name"></h3>

                        <!-- Qualification -->
                        <p x-show="member.qualification"
                           class="mt-1 text-sm font-semibold text-indigo-700"
                           x-text="member.qualification"></p>

                        <!-- Optional Designation -->
                        <p x-show="member.designation"
                           class="mt-1 text-xs text-slate-500"
                           x-text="member.designation"></p>
                    </div>
                </template>
            </div>
        </div>
    </section>
</div>

<script>
    const __FACULTY_INITIAL__ = @json($initialFaculties);
    const __FACULTY_API_URL__ = @json($apiUrl, JSON_UNESCAPED_SLASHES);

    function facultyPage() {
        return {
            faculties: Array.isArray(__FACULTY_INITIAL__) ? __FACULTY_INITIAL__ : [],

            init() {
                this.refreshFromApi();
            },

            async refreshFromApi() {
                try {
                    const res = await fetch(__FACULTY_API_URL__, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const json = await res.json();
                    if (Array.isArray(json.data)) {
                        this.faculties = json.data;
                    }
                } catch (err) {
                    // Keep initial payload if network fetch fails
                }
            }
        };
    }
</script>
@endsection
