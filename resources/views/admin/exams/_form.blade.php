@php
    $isEdit = isset($exam);
    $defaultSessionId = old('academic_session_id', $isEdit ? $exam->academic_session_id : optional($sessions->firstWhere('is_current', true) ?? $sessions->first())->id);
    $defaultClassId = old('school_class_id', $isEdit ? $exam->school_class_id : '');
    $defaultExamTypeId = old('exam_type_id', $isEdit ? $exam->exam_type_id : '');
    $defaultCreationMode = $isEdit ? 'single' : old('creation_mode', request('mode') === 'bulk' ? 'bulk' : 'single');
    $defaultExamTypeIds = old('exam_type_ids', $examTypes->pluck('id')->all());

    $existingMap = [];
    if (old('subjects')) {
        foreach (old('subjects') as $row) {
            if (!empty($row['subject_id'])) {
                $existingMap[(int) $row['subject_id']] = $row;
            }
        }
    } elseif ($isEdit) {
        foreach ($exam->examSubjects as $es) {
            $existingMap[$es->subject_id] = [
                'subject_id' => $es->subject_id,
                'exam_date' => $es->exam_date ? $es->exam_date->format('Y-m-d') : '',
                'max_marks' => $es->max_marks,
                'pass_marks' => $es->pass_marks,
                'is_grading_enabled' => $es->is_grading_enabled ? 1 : 0,
            ];
        }
    }
@endphp

<div x-data="examConfigurator()" x-init="init()" class="space-y-8">
    @if(! $isEdit)
        <input type="hidden" name="creation_mode" :value="creationMode">
        <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Creation Mode</h3>
                <p class="text-xs text-slate-500">Create one exam or create all selected exam types (Quarterly, Half Yearly, Annual, etc.) at once for a class.</p>
            </div>
            <div class="inline-flex bg-slate-200/80 p-1 rounded-xl shrink-0">
                <button type="button" @click="creationMode = 'single'"
                        :class="creationMode === 'single' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold transition">
                    Single Exam Type
                </button>
                <button type="button" @click="creationMode = 'bulk'"
                        :class="creationMode === 'bulk' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold transition">
                    Multiple / All Exam Types
                </button>
            </div>
        </div>
    @endif

    <!-- Basic Details -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Academic Session <span class="text-red-500">*</span></label>
            <select name="academic_session_id" required class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 bg-white">
                <option value="">Select Session</option>
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}" {{ $defaultSessionId == $session->id ? 'selected' : '' }}>
                        {{ $session->name }} {{ $session->is_current ? '(Current)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Class <span class="text-red-500">*</span></label>
            <select name="school_class_id" x-model="classId" @change="loadClassSubjects()" required
                    class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 bg-white">
                <option value="">Select Class</option>
                @foreach($classes as $cls)
                    <option value="{{ $cls->id }}" {{ $defaultClassId == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>

        <div x-show="creationMode === 'single'">
            <label class="block text-sm font-semibold text-slate-700 mb-1">Exam Type <span class="text-red-500">*</span></label>
            <select name="exam_type_id" x-model="examTypeId" @change="onExamTypeChange()"
                    :disabled="creationMode !== 'single'" :required="creationMode === 'single'"
                    class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 bg-white">
                <option value="">Select Exam Type</option>
                @foreach($examTypes as $type)
                    <option value="{{ $type->id }}" data-name="{{ $type->name }}" data-multiple="{{ $type->allow_multiple ? '1' : '0' }}"
                            {{ $defaultExamTypeId == $type->id ? 'selected' : '' }}>
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    @if(! $isEdit)
        <div x-show="creationMode === 'bulk'" class="border border-indigo-200 bg-indigo-50/40 rounded-2xl p-5 space-y-4" style="display:none;">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <label class="block text-sm font-bold text-slate-800">Select Exam Types to Create at Once <span class="text-red-500">*</span></label>
                    <p class="text-xs text-slate-600">Each selected exam type will be created for the chosen session and class with the subject marks configuration below.</p>
                </div>
                <div class="flex gap-3 text-xs font-semibold">
                    <button type="button" @click="toggleExamTypes(true)" class="text-indigo-600 hover:text-indigo-800">Select All</button>
                    <button type="button" @click="toggleExamTypes(false)" class="text-slate-500 hover:text-slate-700">Clear All</button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach($examTypes as $type)
                    <label class="flex items-center gap-2.5 p-3 bg-white border border-slate-200 rounded-xl cursor-pointer hover:border-indigo-300 transition">
                        <input type="checkbox" name="exam_type_ids[]" value="{{ $type->id }}"
                               :disabled="creationMode !== 'bulk'"
                               class="exam-type-checkbox h-4 w-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500"
                               {{ in_array($type->id, $defaultExamTypeIds) ? 'checked' : '' }}>
                        <span class="text-sm font-semibold text-slate-800">{{ $type->name }}</span>
                    </label>
                @endforeach
            </div>

            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                <input type="hidden" name="skip_existing" value="0" :disabled="creationMode !== 'bulk'">
                <input type="checkbox" name="skip_existing" value="1" checked :disabled="creationMode !== 'bulk'"
                       class="h-4 w-4 text-indigo-600 rounded border-slate-300">
                <span>Skip exam types that are already configured for this session &amp; class</span>
            </label>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="md:col-span-2" x-show="creationMode === 'single'">
            <label class="block text-sm font-semibold text-slate-700 mb-1">Examination Title</label>
            <input type="text" name="name" x-model="examName" :disabled="creationMode !== 'single'"
                   placeholder="Auto-filled from Exam Type or customize (e.g. Unit Test 1)"
                   class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
            <p class="text-xs text-slate-500 mt-1" x-show="allowMultipleHint" style="display:none;">
                This exam type supports multiple instances per session &amp; class — give each instance a unique title.
            </p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Start Date</label>
            <input type="date" name="start_date" value="{{ old('start_date', $isEdit && $exam->start_date ? $exam->start_date->format('Y-m-d') : '') }}"
                   class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">End Date</label>
            <input type="date" name="end_date" value="{{ old('end_date', $isEdit && $exam->end_date ? $exam->end_date->format('Y-m-d') : '') }}"
                   class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="md:col-span-3">
            <label class="block text-sm font-semibold text-slate-700 mb-1">Description <span class="text-slate-400 font-normal">(Optional)</span></label>
            <input type="text" name="description" value="{{ old('description', $isEdit ? $exam->description : '') }}"
                   placeholder="Optional exam instructions or schedule notes"
                   class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Status</label>
            <select name="status" class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 bg-white">
                <option value="Active" {{ old('status', $isEdit ? $exam->status : 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                <option value="Inactive" {{ old('status', $isEdit ? $exam->status : 'Active') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
    </div>

    <!-- Subject Configuration -->
    <div class="border border-slate-200 rounded-2xl overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-slate-900 font-['Outfit']">Configure Subjects, Exam Dates &amp; Maximum Marks</h3>
                <p class="text-xs text-slate-500">Select the subjects applicable to this examination. Each subject can have its own date and max marks.</p>
            </div>
            <div class="flex gap-3 text-xs font-semibold" x-show="subjects.length > 0">
                <button type="button" @click="toggleAll(true)" class="text-indigo-600 hover:text-indigo-800">Select All</button>
                <button type="button" @click="toggleAll(false)" class="text-slate-500 hover:text-slate-700">Clear All</button>
            </div>
        </div>

        <div x-show="!classId" class="p-8 text-center text-sm text-slate-500">
            Select a <strong>Class</strong> above to load subjects assigned to that class.
        </div>

        <div x-show="loading" class="p-8 text-center text-sm text-indigo-600 font-medium" style="display:none;">
            Loading subjects for selected class...
        </div>

        <div x-show="classId && !loading && subjects.length === 0" class="p-8 text-center text-sm text-amber-700 bg-amber-50" style="display:none;">
            No active subjects are assigned to this class yet.
            <a href="{{ route('admin.subjects.create') }}" class="underline font-semibold">Assign subjects first</a>.
        </div>

        <div x-show="subjects.length > 0 && !loading" class="overflow-x-auto" style="display:none;">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Include</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Subject</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Exam Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Max Marks *</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Pass Marks (Opt)</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Grading</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    <template x-for="(sub, idx) in subjects" :key="sub.id">
                        <tr :class="sub.selected ? 'bg-indigo-50/20' : 'opacity-65'">
                            <td class="px-4 py-3">
                                <input type="checkbox" x-model="sub.selected"
                                       class="h-4 w-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                                <input type="hidden" :name="'subjects[' + idx + '][subject_id]'" :value="sub.id" :disabled="!sub.selected">
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-sm font-bold text-slate-900" x-text="sub.name"></span>
                                <span x-show="sub.code" class="ml-1.5 text-xs font-mono bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded" x-text="sub.code"></span>
                            </td>
                            <td class="px-4 py-3">
                                <input type="date" :name="'subjects[' + idx + '][exam_date]'" x-model="sub.exam_date" :disabled="!sub.selected"
                                       class="px-3 py-1.5 border border-slate-300 rounded-lg text-sm disabled:bg-slate-100">
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" step="0.01" min="1" max="1000" :name="'subjects[' + idx + '][max_marks]'" x-model="sub.max_marks"
                                       :disabled="!sub.selected" :required="sub.selected"
                                       class="w-28 px-3 py-1.5 border border-slate-300 rounded-lg text-sm disabled:bg-slate-100">
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" step="0.01" min="0" max="1000" :name="'subjects[' + idx + '][pass_marks]'" x-model="sub.pass_marks"
                                       :disabled="!sub.selected" placeholder="e.g. 33"
                                       class="w-28 px-3 py-1.5 border border-slate-300 rounded-lg text-sm disabled:bg-slate-100">
                            </td>
                            <td class="px-4 py-3">
                                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                                    <input type="hidden" :name="'subjects[' + idx + '][is_grading_enabled]'" value="0" :disabled="!sub.selected">
                                    <input type="checkbox" :name="'subjects[' + idx + '][is_grading_enabled]'" value="1" x-model="sub.is_grading_enabled"
                                           :disabled="!sub.selected" class="h-4 w-4 text-indigo-600 rounded border-slate-300">
                                    <span>Enabled</span>
                                </label>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function examConfigurator() {
        const preconfigured = @json($existingMap);
        const classSubjectsUrlTemplate = @json(route('admin.academics.api.classSubjects', ['schoolClass' => '__CLASS_ID__']));

        return {
            creationMode: @json($defaultCreationMode),
            classId: @json((string) $defaultClassId),
            examTypeId: @json((string) $defaultExamTypeId),
            examName: @json(old('name', $isEdit ? $exam->name : '')),
            autoNamed: {{ $isEdit ? 'false' : 'true' }},
            allowMultipleHint: false,
            loading: false,
            subjects: [],

            init() {
                this.syncExamTypeMeta();
                if (this.classId) {
                    this.loadClassSubjects();
                }
            },

            onExamTypeChange() {
                const select = document.querySelector('select[name="exam_type_id"]');
                const opt = select ? select.options[select.selectedIndex] : null;
                if (opt && opt.value) {
                    const typeName = opt.getAttribute('data-name') || '';
                    this.allowMultipleHint = opt.getAttribute('data-multiple') === '1';
                    if (this.autoNamed || !this.examName) {
                        this.examName = typeName;
                        this.autoNamed = true;
                    }
                } else {
                    this.allowMultipleHint = false;
                }
            },

            syncExamTypeMeta() {
                const select = document.querySelector('select[name="exam_type_id"]');
                const opt = select ? select.options[select.selectedIndex] : null;
                this.allowMultipleHint = !!(opt && opt.getAttribute('data-multiple') === '1');
            },

            async loadClassSubjects() {
                if (!this.classId) {
                    this.subjects = [];
                    return;
                }
                this.loading = true;
                try {
                    const url = classSubjectsUrlTemplate.replace('__CLASS_ID__', this.classId);
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    const hasPreconfigured = Object.keys(preconfigured).length > 0;

                    this.subjects = (data.subjects || []).map(sub => {
                        const saved = preconfigured[sub.id];
                        return {
                            id: sub.id,
                            name: sub.name,
                            code: sub.code || '',
                            selected: hasPreconfigured ? !!saved : true,
                            exam_date: saved ? (saved.exam_date || '') : '',
                            max_marks: saved ? (saved.max_marks ?? 100) : 100,
                            pass_marks: saved ? (saved.pass_marks ?? 33) : 33,
                            is_grading_enabled: saved ? Boolean(Number(saved.is_grading_enabled ?? 1)) : true,
                        };
                    });
                } finally {
                    this.loading = false;
                }
            },

            toggleAll(state) {
                this.subjects.forEach(s => { s.selected = state; });
            },

            toggleExamTypes(state) {
                document.querySelectorAll('.exam-type-checkbox').forEach(cb => { cb.checked = state; });
            }
        };
    }
</script>
