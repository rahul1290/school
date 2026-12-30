@php
    $vacanciesList = isset($vacancies) ? $vacancies : [];
@endphp
<div id="careers-section"
     x-data="vacancySection()"
     class="bg-white rounded-3xl shadow-[0_15px_40px_rgba(0,0,0,0.08)] overflow-hidden border border-slate-100 p-6 sm:p-8 lg:p-10 w-full">

    <div class="text-center mb-8">
        <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-orange-50 border border-orange-200 text-orange-700 text-xs font-bold uppercase tracking-wider mb-3">
            💼 Join Our Team
        </span>
        <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-['Outfit']">Current Vacancies &amp; Career Application</h3>
        <p class="mt-2.5 text-slate-500 text-sm sm:text-base max-w-2xl mx-auto">
            Explore open teaching and staff positions at Gyanoday Vidya Niketan and submit your application directly online.
        </p>
        <div class="w-24 h-1 bg-gradient-to-r from-orange-500 to-red-500 mx-auto mt-4 rounded-full"></div>
    </div>

    @if(session('vacancy_success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-6 py-4 mb-8 rounded-2xl shadow-sm flex items-start gap-4">
            <span class="text-2xl">✅</span>
            <div>
                <h4 class="font-bold text-base mb-0.5">Application Received!</h4>
                <span class="block text-sm">{{ session('vacancy_success') }}</span>
            </div>
        </div>
    @endif

    @if($errors->hasAny(['vacancy_id', 'applied_position', 'applicant_name', 'phone', 'qualification', 'resume']))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-6 py-4 mb-8 rounded-2xl text-sm">
            <p class="font-bold mb-1">Please review the job application form below:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach(['vacancy_id', 'applied_position', 'applicant_name', 'phone', 'qualification', 'resume'] as $field)
                    @error($field)
                        <li>{{ $message }}</li>
                    @enderror
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Open Vacancies List -->
    @if(count($vacanciesList) > 0)
        <div class="mb-10">
            <h4 class="text-lg font-extrabold text-slate-900 font-['Outfit'] mb-4 flex items-center gap-2">
                <span class="text-indigo-600">📌</span> Open Positions ({{ count($vacanciesList) }})
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($vacanciesList as $vacancy)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-indigo-300 hover:shadow-md p-5 transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h5 class="font-extrabold text-slate-900 text-base font-['Outfit'] leading-snug">{{ $vacancy['title'] }}</h5>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-800 flex-shrink-0">
                                    {{ $vacancy['employment_type'] }}
                                </span>
                            </div>

                            <div class="mt-2.5 flex flex-wrap gap-2 text-xs text-slate-600">
                                @if(!empty($vacancy['department']))
                                    <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-semibold">
                                        🏫 {{ $vacancy['department'] }}
                                    </span>
                                @endif
                                @if(!empty($vacancy['positions_count']))
                                    <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-semibold">
                                        👥 {{ $vacancy['positions_count'] }} Post(s)
                                    </span>
                                @endif
                                @if(!empty($vacancy['last_date']))
                                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-semibold">
                                        ⏳ Apply by {{ $vacancy['last_date'] }}
                                    </span>
                                @endif
                            </div>

                            @if(!empty($vacancy['qualification']))
                                <p class="mt-3 text-xs text-slate-700">
                                    <strong class="text-slate-900">Qualification:</strong> {{ $vacancy['qualification'] }}
                                </p>
                            @endif
                            @if(!empty($vacancy['experience']))
                                <p class="mt-1 text-xs text-slate-700">
                                    <strong class="text-slate-900">Experience:</strong> {{ $vacancy['experience'] }}
                                </p>
                            @endif
                            @if(!empty($vacancy['description']))
                                <p class="mt-2 text-xs text-slate-500 leading-relaxed">{{ $vacancy['description'] }}</p>
                            @endif
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-200/80 flex justify-end">
                            <button type="button"
                                    @click="selectVacancy('{{ $vacancy['id'] }}', '{{ addslashes($vacancy['title']) }}')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                                <span>Apply for this Post</span>
                                <span>&rarr;</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div class="mb-8 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-5 text-center text-sm text-slate-600">
            No specific openings are listed at the moment — you may still submit your resume below for upcoming teaching or staff opportunities.
        </div>
    @endif

    <!-- Job Application Form -->
    <div id="vacancy-apply-form" class="bg-slate-50 rounded-2xl border border-slate-200 p-6 sm:p-8">
        <h4 class="text-xl font-extrabold text-slate-900 font-['Outfit'] mb-1">Apply for a Job</h4>
        <p class="text-xs text-slate-500 mb-6">Submit your qualifications, contact details, and resume (PDF or Word document).</p>

        <form action="{{ route('public.vacancies.apply') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Select Position <span class="text-red-500">*</span></label>
                    <select name="vacancy_id" x-model="selectedVacancyId"
                            class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 outline-none">
                        @foreach($vacanciesList as $vacancy)
                            <option value="{{ $vacancy['id'] }}">{{ $vacancy['title'] }}</option>
                        @endforeach
                        <option value="">General / Other Position</option>
                    </select>
                </div>

                <div x-show="selectedVacancyId === ''" x-transition>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Preferred Role / Subject <span class="text-red-500">*</span></label>
                    <input type="text" name="applied_position" value="{{ old('applied_position') }}"
                           :required="selectedVacancyId === ''"
                           placeholder="e.g. Hindi Teacher / Office Clerk"
                           class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" name="applicant_name" value="{{ old('applicant_name') }}" required
                           placeholder="Your full name"
                           class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Mobile Number <span class="text-red-500">*</span></label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required
                           placeholder="+91 xxxxx xxxxx"
                           class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Email Address (Optional)</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           placeholder="name@example.com"
                           class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Highest Qualification <span class="text-red-500">*</span></label>
                    <input type="text" name="qualification" value="{{ old('qualification') }}" required
                           placeholder="e.g. M.Sc. (Maths), B.Ed."
                           class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Experience (Optional)</label>
                    <input type="text" name="experience_years" value="{{ old('experience_years') }}"
                           placeholder="e.g. 2 Years / Fresher"
                           class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Upload Resume / CV (PDF, DOC, JPG - Max 5MB)</label>
                    <input type="file" name="resume" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                           class="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Current Address (Optional)</label>
                <input type="text" name="current_address" value="{{ old('current_address') }}"
                       placeholder="Village / City / District"
                       class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 outline-none">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Brief Note / Why You Want to Join (Optional)</label>
                <textarea name="cover_note" rows="3"
                          placeholder="Mention subjects you can teach or relevant achievements..."
                          class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 outline-none resize-none">{{ old('cover_note') }}</textarea>
            </div>

            <div class="pt-2 text-center">
                <button type="submit"
                        class="w-full sm:w-auto px-10 py-3.5 bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-bold rounded-xl shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all inline-flex items-center justify-center gap-2 cursor-pointer">
                    <span>Submit Job Application</span>
                    <span>📄</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function vacancySection() {
        const defaultId = @json(old('vacancy_id') !== null ? (string) old('vacancy_id') : (count($vacanciesList) > 0 ? (string) $vacanciesList[0]['id'] : ''));
        return {
            selectedVacancyId: defaultId,
            selectVacancy(id) {
                this.selectedVacancyId = String(id);
                const el = document.getElementById('vacancy-apply-form');
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        };
    }
</script>
