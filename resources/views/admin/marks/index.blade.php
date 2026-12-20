@extends('layouts.admin')

@section('title', 'Admin - Student Marks Entry')

@section('content')
<div x-data="marksFilter()" x-init="init()">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 font-['Outfit'] tracking-tight">Student Marks Entry</h1>
            <p class="text-slate-500 text-sm mt-1">Academic Session &rarr; Class &rarr; Examination &rarr; Subject &rarr; Students</p>
        </div>
        @if($selectedExam)
            <a href="{{ route('admin.results.index', ['academic_session_id' => $selectedSessionId, 'school_class_id' => $selectedClassId, 'exam_id' => $selectedExam->id, 'scope' => 'all']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-50 transition">
                View Exam Results &rarr;
            </a>
        @endif
    </div>

    @include('partials.admin_alerts')

    @if(!empty($loadError))
        <div class="mb-6 bg-amber-50 border border-amber-300 text-amber-800 px-4 py-3 rounded-xl text-sm font-medium">
            {{ $loadError }}
        </div>
    @endif

    <!-- Hierarchy Selector -->
    <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6 mb-6">
        <form action="{{ route('admin.marks.index') }}" method="GET" x-ref="filterForm" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">1. Academic Session</label>
                <select name="academic_session_id" x-model="sessionId" @change="loadExams()" required
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm bg-white focus:ring-2 focus:ring-indigo-500">
                    <option value="">Select Session</option>
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}" {{ $selectedSessionId == $session->id ? 'selected' : '' }}>
                            {{ $session->name }} {{ $session->is_current ? '(Current)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">2. Class</label>
                <select name="school_class_id" x-model="classId" @change="loadExams()" required
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm bg-white focus:ring-2 focus:ring-indigo-500">
                    <option value="">Select Class</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">3. Examination</label>
                <select name="exam_id" x-model="examId" @change="loadExamSubjects()" required
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm bg-white focus:ring-2 focus:ring-indigo-500">
                    <option value="">Select Examination</option>
                    <template x-for="ex in exams" :key="ex.id">
                        <option :value="String(ex.id)" :selected="String(ex.id) === String(examId)" x-text="ex.name"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">4. Subject</label>
                <select name="subject_id" x-model="subjectId" required
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm bg-white focus:ring-2 focus:ring-indigo-500">
                    <option value="">Select Subject</option>
                    <template x-for="sub in examSubjects" :key="sub.subject_id">
                        <option :value="String(sub.subject_id)" :selected="String(sub.subject_id) === String(subjectId)"
                                x-text="sub.name + ' (Max: ' + sub.max_marks + ')'"></option>
                    </template>
                </select>
            </div>

            <div>
                <button type="submit" class="w-full bg-indigo-600 text-white font-semibold py-2.5 px-4 rounded-xl hover:bg-indigo-700 transition text-sm">
                    Load Students
                </button>
            </div>
        </form>
    </div>

    @if($sheetData)
        @php
            $examSubject = $sheetData['examSubject'];
            $rows = $sheetData['rows'];
            $isPublished = $sheetData['isPublished'];
            $gradingRules = $sheetData['gradingRules'];
            $oldEntries = collect(old('entries', []))->keyBy('admission_id');
        @endphp

        <!-- Sheet Status & Metadata -->
        <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex flex-wrap items-center gap-6">
                    <div>
                        <span class="block text-xs font-semibold text-slate-500 uppercase">Subject</span>
                        <span class="text-base font-bold text-slate-900">{{ $examSubject->subject->name ?? '' }}</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-slate-500 uppercase">Maximum Marks</span>
                        <span class="text-base font-bold text-indigo-700">{{ $examSubject->max_marks }}</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-slate-500 uppercase">Pass Marks</span>
                        <span class="text-base font-semibold text-slate-800">{{ $examSubject->pass_marks !== null ? $examSubject->pass_marks : 'As per Grading' }}</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-slate-500 uppercase">Exam Date</span>
                        <span class="text-sm font-medium text-slate-700">{{ $examSubject->exam_date ? $examSubject->exam_date->format('d M Y') : '—' }}</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-slate-500 uppercase">Grading</span>
                        <span class="text-sm font-medium text-slate-700">{{ $examSubject->is_grading_enabled ? 'Enabled' : 'Disabled' }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @if($isPublished)
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Published (Locked)
                        </span>
                        <form action="{{ route('admin.marks.reopen') }}" method="POST"
                              onsubmit="return confirm('Reopen published marks for editing? They will move back to Draft until republished.');">
                            @csrf
                            <input type="hidden" name="academic_session_id" value="{{ $selectedSessionId }}">
                            <input type="hidden" name="school_class_id" value="{{ $selectedClassId }}">
                            <input type="hidden" name="exam_id" value="{{ $selectedExamId }}">
                            <input type="hidden" name="subject_id" value="{{ $selectedSubjectId }}">
                            <button type="submit" class="px-4 py-2 bg-amber-500 text-white text-xs font-bold rounded-xl hover:bg-amber-600 transition">
                                Reopen for Editing
                            </button>
                        </form>
                    @else
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            Draft / Editable
                        </span>
                    @endif
                </div>
            </div>
        </div>

        @if($rows->isEmpty())
            <div class="bg-white shadow-sm rounded-2xl border border-slate-200 p-10 text-center">
                <p class="text-slate-700 font-semibold">No enrolled students found for this class and academic session.</p>
                <p class="text-sm text-slate-500 mt-1">
                    Approve admissions or enroll students in
                    <a href="{{ route('admin.sessions.index', ['session_id' => $selectedSessionId, 'class_id' => $selectedClassId]) }}" class="text-indigo-600 underline font-semibold">
                        Academic Sessions &amp; Enrollments
                    </a>.
                </p>
            </div>
        @else
            <div x-data="marksTable({{ (float) $examSubject->max_marks }}, {{ $examSubject->is_grading_enabled ? 'true' : 'false' }}, @js($gradingRules))"
                 class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-hidden">
                <form action="{{ route('admin.marks.save') }}" method="POST" @submit="return validateBeforeSubmit($event)">
                    @csrf
                    <input type="hidden" name="academic_session_id" value="{{ $selectedSessionId }}">
                    <input type="hidden" name="school_class_id" value="{{ $selectedClassId }}">
                    <input type="hidden" name="exam_id" value="{{ $selectedExamId }}">
                    <input type="hidden" name="subject_id" value="{{ $selectedSubjectId }}">

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Adm / Roll No</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Student Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Max Marks</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Obtained Marks</th>
                                    @if($examSubject->is_grading_enabled)
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Grade</th>
                                    @endif
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Remarks (Optional)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach($rows as $idx => $row)
                                    @php
                                        $adm = $row['admission'];
                                        $enr = $row['enrollment'];
                                        $oldRow = $oldEntries->get($adm->id);
                                        $initAtt = $oldRow['attendance_status'] ?? $row['attendance_status'];
                                        $initMarks = $oldRow !== null ? ($oldRow['obtained_marks'] ?? '') : ($row['obtained_marks'] !== null ? $row['obtained_marks'] : '');
                                        $initRemarks = $oldRow['remarks'] ?? ($row['remarks'] ?? '');
                                    @endphp
                                    <tr x-data="{
                                            attendance: @js($initAtt),
                                            marks: @js((string) $initMarks),
                                            remarks: @js((string) $initRemarks)
                                        }"
                                        :class="attendance !== 'Present' ? 'bg-slate-50/80' : ''"
                                        class="hover:bg-slate-50/40">
                                        <td class="px-4 py-3 whitespace-nowrap text-sm font-mono font-semibold text-slate-700">
                                            {{ $enr->display_identifier }}
                                            <input type="hidden" name="entries[{{ $idx }}][admission_id]" value="{{ $adm->id }}">
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="text-sm font-bold text-slate-900">{{ $adm->name }}</div>
                                            <div class="text-xs text-slate-500">{{ $adm->father_name }}</div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <select name="entries[{{ $idx }}][attendance_status]" x-model="attendance"
                                                    @change="if(attendance !== 'Present') marks = ''"
                                                    {{ $isPublished ? 'disabled' : '' }}
                                                    class="px-3 py-1.5 border border-slate-300 rounded-lg text-xs font-semibold bg-white disabled:bg-slate-100">
                                                <option value="Present">Present</option>
                                                <option value="Absent">Absent</option>
                                                <option value="Medical">Medical Leave</option>
                                                <option value="Exempt">Exempt</option>
                                            </select>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-sm font-semibold text-slate-600">
                                            {{ $examSubject->max_marks }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <input type="number" step="0.01" min="0" max="{{ $examSubject->max_marks }}"
                                                   name="entries[{{ $idx }}][obtained_marks]"
                                                   x-model="marks"
                                                   :disabled="{{ $isPublished ? 'true' : 'attendance !== \'Present\'' }}"
                                                   :class="isInvalid(attendance, marks) ? 'border-red-500 bg-red-50 text-red-700' : 'border-slate-300'"
                                                   placeholder="0 - {{ $examSubject->max_marks }}"
                                                   class="w-32 px-3 py-1.5 border rounded-lg text-sm font-semibold focus:ring-2 focus:ring-indigo-500 disabled:bg-slate-100">
                                            <p x-show="isInvalid(attendance, marks)" class="text-[11px] text-red-600 font-semibold mt-0.5" style="display:none;">
                                                Must be 0–{{ $examSubject->max_marks }}
                                            </p>
                                        </td>
                                        @if($examSubject->is_grading_enabled)
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold"
                                                      :class="gradeBadgeClass(attendance, marks)"
                                                      x-text="computeGrade(attendance, marks)"></span>
                                            </td>
                                        @endif
                                        <td class="px-4 py-3">
                                            <input type="text" name="entries[{{ $idx }}][remarks]" x-model="remarks"
                                                   {{ $isPublished ? 'disabled' : '' }}
                                                   placeholder="Optional remark"
                                                   class="w-full min-w-[160px] px-3 py-1.5 border border-slate-300 rounded-lg text-sm disabled:bg-slate-100">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if(! $isPublished)
                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <p class="text-xs text-slate-500">
                                <strong>Save Draft</strong> lets you edit marks later. <strong>Submit &amp; Publish</strong> finalizes marks and includes them in official results.
                            </p>
                            <div class="flex items-center gap-3">
                                <button type="submit" name="action" value="draft"
                                        class="px-6 py-2.5 bg-white border border-slate-300 text-slate-800 font-semibold rounded-xl hover:bg-slate-100 transition text-sm">
                                    Save Draft
                                </button>
                                <button type="submit" name="action" value="publish"
                                        onclick="return confirm('Publish marks for all students in this subject? Published marks will be locked from further edits unless reopened.');"
                                        class="px-6 py-2.5 bg-emerald-600 text-white font-semibold rounded-xl shadow-sm hover:bg-emerald-700 transition text-sm">
                                    Submit &amp; Publish
                                </button>
                            </div>
                        </div>
                    @endif
                </form>
            </div>
        @endif
    @endif
</div>

<script>
    function marksFilter() {
        const examsApiUrl = @json(route('admin.academics.api.exams'));
        const examSubjectsUrlTemplate = @json(route('admin.academics.api.examSubjects', ['exam' => '__EXAM_ID__']));

        return {
            sessionId: @json((string) ($selectedSessionId ?? '')),
            classId: @json((string) ($selectedClassId ?? '')),
            examId: @json((string) ($selectedExamId ?? '')),
            subjectId: @json((string) ($selectedSubjectId ?? '')),
            exams: @json($exams->map(fn($e) => ['id' => $e->id, 'name' => $e->name])->values()),
            examSubjects: @json($examSubjects->map(fn($es) => ['subject_id' => $es->subject_id, 'name' => $es->subject->name, 'max_marks' => $es->max_marks])->values()),

            init() {},

            async loadExams() {
                this.examId = '';
                this.subjectId = '';
                this.exams = [];
                this.examSubjects = [];
                if (!this.sessionId || !this.classId) return;

                if (window.showAdminLoader) window.showAdminLoader('Loading examinations...');
                try {
                    const url = `${examsApiUrl}?academic_session_id=${encodeURIComponent(this.sessionId)}&school_class_id=${encodeURIComponent(this.classId)}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    this.exams = data.exams || [];
                } finally {
                    if (window.hideAdminLoader) window.hideAdminLoader();
                }
            },

            async loadExamSubjects() {
                this.subjectId = '';
                this.examSubjects = [];
                if (!this.examId) return;

                if (window.showAdminLoader) window.showAdminLoader('Loading exam subjects...');
                try {
                    const url = examSubjectsUrlTemplate.replace('__EXAM_ID__', this.examId);
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    this.examSubjects = data.subjects || [];
                } finally {
                    if (window.hideAdminLoader) window.hideAdminLoader();
                }
            }
        };
    }

    function marksTable(maxMarks, gradingEnabled, gradingRules) {
        return {
            isInvalid(attendance, marks) {
                if (attendance !== 'Present' || marks === '' || marks === null) return false;
                const val = Number(marks);
                return Number.isNaN(val) || val < 0 || val > maxMarks;
            },
            matchRule(marks) {
                if (marks === '' || marks === null || maxMarks <= 0) return null;
                const val = Number(marks);
                if (Number.isNaN(val) || val < 0 || val > maxMarks) return null;
                const pct = Math.round(((val / maxMarks) * 100) * 100) / 100;
                return gradingRules.find(r => pct >= Number(r.min_percentage) && pct <= Number(r.max_percentage)) || null;
            },
            computeGrade(attendance, marks) {
                if (attendance !== 'Present') return attendance;
                if (!gradingEnabled) return '—';
                const rule = this.matchRule(marks);
                return rule ? rule.grade : '—';
            },
            gradeBadgeClass(attendance, marks) {
                if (attendance === 'Absent') return 'bg-red-100 text-red-700';
                if (attendance === 'Medical' || attendance === 'Exempt') return 'bg-slate-200 text-slate-700';
                const rule = this.matchRule(marks);
                if (!rule) return 'bg-slate-100 text-slate-500';
                return rule.is_passing ? 'bg-indigo-100 text-indigo-800' : 'bg-red-100 text-red-700';
            },
            validateBeforeSubmit(event) {
                const inputs = event.target.querySelectorAll('input[type="number"]');
                for (const input of inputs) {
                    if (!input.disabled && input.value !== '') {
                        const val = Number(input.value);
                        if (Number.isNaN(val) || val < 0 || val > maxMarks) {
                            alert(`Obtained marks (${input.value}) cannot exceed maximum marks (${maxMarks}) or be negative.`);
                            input.focus();
                            event.preventDefault();
                            return false;
                        }
                    }
                }
                return true;
            }
        };
    }
</script>
@endsection
