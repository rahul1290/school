@extends('layouts.app')

@section('title', $page->title . ' - Gyanoday Vidya Niketan')

@section('content')
<div class="bg-white min-h-screen">
    <div class="w-full">
        
        <!-- Header section -->
        <div class="bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-950 py-16 px-4 md:px-8 text-center relative overflow-hidden">
            <!-- Logo Watermark Background Overlay -->
            <div class="absolute inset-0 z-0 opacity-[0.06] pointer-events-none" 
                 style="background-image: url('{{ asset("images/logo.png") }}'); background-repeat: repeat; background-size: 70px 70px;">
            </div>

            <!-- Decorative elements -->
            <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-white opacity-5 blur-3xl"></div>
            <div class="absolute bottom-0 left-0 -ml-16 -mb-16 w-48 h-48 rounded-full bg-white opacity-5 blur-2xl"></div>
            
            <h1 class="text-4xl md:text-5xl font-extrabold text-white font-['Outfit'] relative z-10">{{ $page->title }}</h1>
            <div class="w-24 h-1 bg-amber-500 mx-auto mt-6 rounded-full relative z-10"></div>
        </div>

        <!-- Content section -->
        @if($page->map_iframe)
        <div class="max-w-[95%] xl:max-w-[90%] mx-auto px-4 md:px-8 py-8 lg:py-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
                <!-- Address / Content section (takes 4 columns) -->
                <div class="lg:col-span-4 contact-container">
                    {!! $page->content !!}
                </div>
                
                <!-- Map section (takes the remaining 8 columns) -->
                <div class="lg:col-span-8 w-full rounded-[24px] overflow-hidden shadow-2xl border border-slate-100 h-[400px] md:h-[480px]">
                    {!! str_replace('width="100%"', 'width="100%" style="border:0; width: 100%; height: 100%; display: block;"', $page->map_iframe) !!}
                </div>
            </div>
        </div>

        @if($page->slug === 'contact')
            <div class="max-w-[95%] xl:max-w-[90%] mx-auto px-4 md:px-8 pb-16 pt-4">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <div class="lg:col-span-5">
                        @include('partials.contact_form')
                    </div>
                    <div class="lg:col-span-7">
                        @include('partials.vacancy_section')
                    </div>
                </div>
            </div>
        @endif

        <style>
            /* Override DB-seeded page layouts to fit perfectly in the side-by-side grid */
            .contact-container section.bg-gradient-to-br {
                background: none !important;
                padding: 0 !important;
            }
            .contact-container .max-w-5xl {
                max-width: 100% !important;
                margin: 0 !important;
            }
        </style>
        @else
        <div class="w-full px-6 md:px-12 lg:px-24 py-12 lg:py-16 prose prose-lg prose-slate max-w-none">
            {!! $page->content !!}
        </div>

        @if($page->slug === 'contact')
            <div class="max-w-[95%] xl:max-w-[90%] mx-auto px-4 md:px-8 pb-16 pt-4">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <div class="lg:col-span-5">
                        @include('partials.contact_form')
                    </div>
                    <div class="lg:col-span-7">
                        @include('partials.vacancy_section')
                    </div>
                </div>
            </div>
        @endif

        @if($page->slug === 'about-us')
        <!-- Sub-menu links grid with descriptions -->
        <div class="w-full px-6 md:px-12 lg:px-24 pb-20">
            <div class="max-w-5xl mx-auto">
                <h3 class="text-2xl font-bold text-slate-800 mb-8 border-b border-slate-100 pb-4 font-['Outfit']">Explore More About Gyanoday Vidya Niketan</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Establishment & Objectives Card -->
                    <a href="{{ url('/aboutus/establishment-objecties') }}" class="group block p-6 bg-slate-50 hover:bg-gradient-to-br hover:from-orange-500 hover:to-red-500 rounded-2xl border border-slate-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <div class="flex items-center gap-4 mb-3">
                            <span class="text-3xl p-3 bg-white rounded-xl group-hover:scale-110 transition-transform shadow-sm">📜</span>
                            <h4 class="text-xl font-bold text-slate-900 group-hover:text-white font-['Outfit']">Establishment & Objectives</h4>
                        </div>
                        <p class="text-slate-600 group-hover:text-orange-50 text-sm leading-relaxed">
                            Discover our rich heritage, founding milestones, and how we grew to become a premier educational institution in Deorbija.
                        </p>
                    </a>

                    <!-- Campus & Infrastructure Card -->
                    <a href="{{ url('/aboutus/campus') }}" class="group block p-6 bg-slate-50 hover:bg-gradient-to-br hover:from-orange-500 hover:to-red-500 rounded-2xl border border-slate-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <div class="flex items-center gap-4 mb-3">
                            <span class="text-3xl p-3 bg-white rounded-xl group-hover:scale-110 transition-transform shadow-sm">🏫</span>
                            <h4 class="text-xl font-bold text-slate-900 group-hover:text-white font-['Outfit']">Campus & Infrastructure</h4>
                        </div>
                        <p class="text-slate-600 group-hover:text-orange-50 text-sm leading-relaxed">
                            Explore our state-of-the-art smart classrooms, advanced computer and science laboratories, library, and sports facilities.
                        </p>
                    </a>

                    <!-- Achievements Card -->
                    <a href="{{ url('/aboutus/achievements') }}" class="group block p-6 bg-slate-50 hover:bg-gradient-to-br hover:from-orange-500 hover:to-red-500 rounded-2xl border border-slate-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <div class="flex items-center gap-4 mb-3">
                            <span class="text-3xl p-3 bg-white rounded-xl group-hover:scale-110 transition-transform shadow-sm">🏆</span>
                            <h4 class="text-xl font-bold text-slate-900 group-hover:text-white font-['Outfit']">Achievements</h4>
                        </div>
                        <p class="text-slate-600 group-hover:text-orange-50 text-sm leading-relaxed">
                            Read about our academic records, board results, athletic medals, and over 55 student selections into Navodaya Vidyalaya.
                        </p>
                    </a>

                    <!-- Rules & Regulations Card -->
                    <a href="{{ url('/aboutus/rules-and-regulations') }}" class="group block p-6 bg-slate-50 hover:bg-gradient-to-br hover:from-orange-500 hover:to-red-500 rounded-2xl border border-slate-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <div class="flex items-center gap-4 mb-3">
                            <span class="text-3xl p-3 bg-white rounded-xl group-hover:scale-110 transition-transform shadow-sm">📋</span>
                            <h4 class="text-xl font-bold text-slate-900 group-hover:text-white font-['Outfit']">Rules & Regulations</h4>
                        </div>
                        <p class="text-slate-600 group-hover:text-orange-50 text-sm leading-relaxed">
                            Understand our guidelines regarding student discipline, dress code standards, academic attendance, and fee structures.
                        </p>
                    </a>

                    <!-- Faculties / Our Team Card -->
                    <a href="{{ route('public.faculties.index') }}" class="group block p-6 bg-slate-50 hover:bg-gradient-to-br hover:from-orange-500 hover:to-red-500 rounded-2xl border border-slate-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 md:col-span-2">
                        <div class="flex items-center gap-4 mb-3">
                            <span class="text-3xl p-3 bg-white rounded-xl group-hover:scale-110 transition-transform shadow-sm">👩‍🏫</span>
                            <h4 class="text-xl font-bold text-slate-900 group-hover:text-white font-['Outfit']">Faculties &amp; Our Team</h4>
                        </div>
                        <p class="text-slate-600 group-hover:text-orange-50 text-sm leading-relaxed">
                            Meet our dedicated and experienced teachers who mentor and guide every student towards academic excellence and holistic growth.
                        </p>
                    </a>
                </div>
            </div>
        </div>
        @endif
        @endif

    </div>
</div>
@endsection
