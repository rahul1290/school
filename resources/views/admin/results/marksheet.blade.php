@php
    $admission = $marksheet['admission'];
    $session = $marksheet['session'];
    $schoolClass = $marksheet['schoolClass'];
    $enrollment = $marksheet['enrollment'];
    $columns = $marksheet['columns'];
    $subjectRows = $marksheet['subjectRows'];
    $columnTotals = $marksheet['columnTotals'];
    $isPublic = ! empty($isPublic);

    $sessionLabel = str_replace('-', ' - ', $session->name ?? '');
    $classCode = $schoolClass ? $schoolClass->code : $admission->class;
    $classLabel = preg_replace('/^\s*class\s+/i', '', trim((string) $classCode));

    $dobFormatted = '';
    if (! empty($admission->dob)) {
        try {
            $dobFormatted = \Carbon\Carbon::parse($admission->dob)->format('d-m-Y');
        } catch (\Throwable $e) {
            $dobFormatted = (string) $admission->dob;
        }
    }

    $rollDisplay = $enrollment && $enrollment->roll_no ? $enrollment->roll_no : '';
    $admissionNoDisplay = $admission->admission_no ?? '';

    $regNo = isset($global_settings['school_reg_no']) && $global_settings['school_reg_no'] ? $global_settings['school_reg_no'] : '21028';
    $schoolCode = isset($global_settings['school_code']) && $global_settings['school_code'] ? $global_settings['school_code'] : '304809';

    $fmt = function ($val) {
        if ($val === null || $val === '') {
            return '';
        }
        if (is_string($val) && ! is_numeric($val)) {
            return $val;
        }
        $num = (float) $val;
        return fmod($num, 1.0) === 0.0
            ? (string) intval($num)
            : rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Marksheet - {{ $admission->name }} ({{ $session->name }})</title>
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --sheet-navy: #2b2f88;
            --sheet-red: #e22327;
            --sheet-orange: #eb7324;
            --sheet-brown: #8b542f;
            --sheet-purple: #6d1e5b;
            --sheet-cyan: #0095d9;
            --sheet-teal: #0e7490;
            --sheet-grey: #7f8184;
        }

        body {
            background-color: #f1f5f9;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .marksheet-font {
            font-family: "Times New Roman", Times, Georgia, serif;
        }

        .sheet-page {
            width: 210mm;
            min-height: 290mm;
            margin: 16px auto 32px auto;
            background: #ffffff;
            padding: 10mm;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
            box-sizing: border-box;
        }

        .sheet-frame {
            border: 1.5px solid var(--sheet-navy);
            min-height: 268mm;
            padding: 14px 18px 18px 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
            position: relative;
            background: #ffffff;
        }

        .student-row {
            display: flex;
            align-items: flex-end;
            gap: 14px;
            margin-bottom: 12px;
            font-size: 15px;
            line-height: 1.3;
        }

        .field-group {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        .field-label {
            color: var(--sheet-navy);
            font-weight: 700;
            white-space: nowrap;
        }

        .field-line {
            flex: 1;
            border-bottom: 1.5px solid var(--sheet-navy);
            min-height: 20px;
            padding: 0 6px 2px 6px;
            color: #111827;
            font-weight: 700;
            font-size: 14.5px;
        }

        .marks-table-wrap {
            position: relative;
            margin-top: 16px;
        }

        .table-watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 1;
            overflow: hidden;
        }

        .table-watermark img {
            width: 300px;
            max-width: 65%;
            height: auto;
            opacity: 0.13;
            filter: grayscale(100%);
        }

        .marks-table {
            width: 100%;
            border-collapse: collapse;
            position: relative;
            z-index: 2;
            background: transparent;
        }

        .marks-table th,
        .marks-table td {
            border: 1.5px solid var(--sheet-navy);
            padding: 8px 6px;
            text-align: center;
            background: transparent;
        }

        .marks-table .subject-col {
            width: 118px;
            color: var(--sheet-red);
            font-weight: 700;
            font-size: 15.5px;
        }

        .marks-table .exam-group-header {
            color: var(--sheet-orange);
            font-weight: 700;
            font-size: 17px;
            padding: 7px 6px;
        }

        .marks-table .sub-header {
            color: var(--sheet-red);
            font-weight: 700;
            font-size: 13px;
            padding: 6px 4px;
            width: 92px;
        }

        .marks-table .max-cell {
            color: var(--sheet-brown);
            font-weight: 700;
            font-size: 15px;
        }

        .marks-table .obtained-cell {
            color: #111827;
            font-weight: 700;
            font-size: 15px;
        }

        .marks-table .failed-cell {
            color: var(--sheet-red);
        }

        .marks-table .total-label {
            color: var(--sheet-red);
            font-weight: 700;
            font-size: 15.5px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm;
            }
            body {
                background: #ffffff !important;
            }
            .print-hidden {
                display: none !important;
            }
            .sheet-page {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            .sheet-frame {
                min-height: 274mm;
            }
        }
    </style>
</head>
<body>

    <!-- Screen Toolbar (hidden when printing) -->
    <div class="print-hidden bg-slate-900 text-white px-6 py-3 shadow-md">
        <div class="max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ $isPublic
                    ? route('public.results.index', ['academic_session_id' => $session->id, 'school_class_id' => optional($schoolClass)->id, 'exam_id' => optional($selectedExam)->id])
                    : route('admin.results.index', ['academic_session_id' => $session->id, 'school_class_id' => optional($schoolClass)->id, 'exam_id' => optional($selectedExam)->id, 'scope' => $publishedOnly ? 'published' : 'all']) }}"
                   class="text-slate-300 hover:text-white font-semibold">
                    &larr; Back to Results
                </a>
                <span class="text-slate-600">|</span>
                <span class="font-semibold text-slate-200">{{ $admission->name }}</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($selectedExam)
                    <a href="{{ $isPublic
                        ? route('public.results.marksheet', ['admission' => $admission->id, 'exam' => $selectedExam->id, 'mode' => 'consolidated'])
                        : route('admin.results.marksheet', ['admission' => $admission->id, 'exam' => $selectedExam->id, 'mode' => 'consolidated', 'scope' => $publishedOnly ? 'published' : 'all']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $mode !== 'single' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' }}">
                        Full Session (Quarterly / Half Yearly / Annual)
                    </a>
                    <a href="{{ $isPublic
                        ? route('public.results.marksheet', ['admission' => $admission->id, 'exam' => $selectedExam->id, 'mode' => 'single'])
                        : route('admin.results.marksheet', ['admission' => $admission->id, 'exam' => $selectedExam->id, 'mode' => 'single', 'scope' => $publishedOnly ? 'published' : 'all']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $mode === 'single' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' }}">
                        {{ $selectedExam->name }} Only
                    </a>
                @endif

                @if(! $isPublic)
                    @php
                        $toggleScopeUrl = $selectedExam
                            ? route('admin.results.marksheet', ['admission' => $admission->id, 'exam' => $selectedExam->id, 'mode' => $mode, 'scope' => $publishedOnly ? 'all' : 'published'])
                            : route('admin.results.sessionMarksheet', ['admission' => $admission->id, 'academicSession' => $session->id, 'scope' => $publishedOnly ? 'all' : 'published']);
                    @endphp
                    <a href="{{ $toggleScopeUrl }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 text-amber-300 hover:bg-slate-700">
                        {{ $publishedOnly ? 'Showing Published Only (Include Drafts)' : 'Including Drafts (Show Published Only)' }}
                    </a>
                @endif

                <button type="button" onclick="window.print()"
                        class="ml-2 px-4 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-lg text-xs shadow cursor-pointer">
                    Print Marksheet
                </button>
            </div>
        </div>
    </div>

    <!-- Printable A4 Marksheet -->
    <div class="sheet-page marksheet-font">
        <div class="sheet-frame">
            <div>
                <!-- Header -->
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;">
                    <div style="width: 105px; flex-shrink: 0; padding-top: 2px;">
                        <img src="{{ asset('images/logo.png') }}" alt="Gyanoday Logo" style="width: 96px; height: auto; object-fit: contain;">
                    </div>

                    <div style="flex: 1; text-align: center;">
                        <h1 style="margin: 0; color: var(--sheet-navy); font-size: 27px; font-weight: 700; letter-spacing: 0.4px; line-height: 1.15;">
                            GYANODAY VIDYA NIKETAN
                        </h1>
                        <p style="margin: 4px 0 8px 0; color: var(--sheet-red); font-size: 18px; font-weight: 500; letter-spacing: 0.4px;">
                            DEORBIJA, BEMETARA (C.G.)
                        </p>
                        <div style="display: inline-block; background-color: var(--sheet-grey); color: #ffffff; font-size: 19px; font-weight: 700; padding: 3px 22px; border-radius: 9999px; line-height: 1.25;">
                            Marksheet
                        </div>
                        <p style="margin: 7px 0 0 0; color: var(--sheet-purple); font-size: 16px; font-weight: 700;">
                            Session {{ $sessionLabel }}
                        </p>
                    </div>

                    <div style="width: 145px; flex-shrink: 0; text-align: left; padding-top: 48px; color: var(--sheet-cyan); font-size: 12.5px; font-weight: 600; line-height: 1.65;">
                        <div>Reg. No. - {{ $regNo }}</div>
                        <div>School Code - {{ $schoolCode }}</div>
                    </div>
                </div>

                <!-- Student Info Lines -->
                <div style="margin-top: 22px;">
                    <div class="student-row">
                        <div class="field-group" style="flex: 1.15;">
                            <span class="field-label">Student Name</span>
                            <span class="field-line">{{ $admission->name }}</span>
                        </div>
                        <div class="field-group" style="flex: 0.95;">
                            <span class="field-label">Class</span>
                            <span class="field-line">{{ $classLabel }}</span>
                        </div>
                    </div>

                    <div class="student-row">
                        <div class="field-group" style="flex: 1.15;">
                            <span class="field-label">Father's Name</span>
                            <span class="field-line">{{ $admission->father_name }}</span>
                        </div>
                        <div class="field-group" style="flex: 0.95;">
                            <span class="field-label">Category</span>
                            <span class="field-line">{{ $admission->category }}</span>
                        </div>
                    </div>

                    <div class="student-row">
                        <div class="field-group" style="flex: 1.15;">
                            <span class="field-label">Mother's Name</span>
                            <span class="field-line">{{ $admission->mother_name }}</span>
                        </div>
                        <div class="field-group" style="flex: 0.95;">
                            <span class="field-label">Caste</span>
                            <span class="field-line">{{ $admission->caste }}</span>
                        </div>
                    </div>

                    <div class="student-row">
                        <div class="field-group" style="flex: 0.85;">
                            <span class="field-label">DOB</span>
                            <span class="field-line">{{ $dobFormatted }}</span>
                        </div>
                        <div class="field-group" style="flex: 1.25;">
                            <span class="field-label">( In words )</span>
                            <span class="field-line">{{ $admission->dob_in_words }}</span>
                        </div>
                    </div>

                    <div class="student-row" style="margin-bottom: 6px;">
                        <div class="field-group" style="flex: 1.15;">
                            <span class="field-label">Roll No.</span>
                            <span class="field-line">{{ $rollDisplay }}</span>
                        </div>
                        <div class="field-group" style="flex: 0.95;">
                            <span class="field-label">Admission No.</span>
                            <span class="field-line">{{ $admissionNoDisplay }}</span>
                        </div>
                    </div>
                </div>

                <!-- Marks Table with Centered Logo Watermark -->
                <div class="marks-table-wrap">
                    <div class="table-watermark">
                        <img src="{{ asset('images/logo.png') }}" alt="Watermark">
                    </div>

                    <table class="marks-table">
                        <thead>
                            <tr>
                                <th rowspan="2" class="subject-col">Subject</th>
                                @foreach($columns as $col)
                                    <th colspan="2" class="exam-group-header">{{ $col['label'] }}</th>
                                @endforeach
                            </tr>
                            <tr>
                                @foreach($columns as $col)
                                    <th class="sub-header">Total Marks</th>
                                    <th class="sub-header">Obtained Marks</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($subjectRows as $row)
                                <tr>
                                    <td class="subject-col">{{ $row['subject']->name }}</td>
                                    @foreach($columns as $colIdx => $col)
                                        @php $cell = $row['cells'][$colIdx]; @endphp
                                        <td class="max-cell">{{ $fmt($cell['max_marks']) }}</td>
                                        <td class="obtained-cell {{ $cell['is_failed'] ? 'failed-cell' : '' }}">
                                            {{ $fmt($cell['obtained_display']) }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 1 + (count($columns) * 2) }}" style="padding: 24px; color: #64748b; font-style: italic;">
                                        No subjects configured for this class yet.
                                    </td>
                                </tr>
                            @endforelse

                            <!-- Total Row -->
                            <tr>
                                <td class="total-label">Total</td>
                                @foreach($columns as $colIdx => $col)
                                    @php $tot = $columnTotals[$colIdx]; @endphp
                                    <td class="max-cell">
                                        {{ $tot['has_configured'] ? $fmt($tot['configured_max']) : '' }}
                                    </td>
                                    <td class="obtained-cell">
                                        {{ $tot['has_marks'] ? $fmt($tot['obtained_total']) : '' }}
                                    </td>
                                @endforeach
                            </tr>

                            <!-- Grade Row -->
                            <tr>
                                <td class="total-label">Grade</td>
                                @foreach($columns as $colIdx => $col)
                                    @php $tot = $columnTotals[$colIdx]; @endphp
                                    <td class="obtained-cell" style="font-size: 13.5px; color: #475569;">
                                        {{ $tot['percentage'] !== null ? $fmt($tot['percentage']) . '%' : '' }}
                                    </td>
                                    <td class="obtained-cell" style="color: var(--sheet-navy);">
                                        {{ $tot['grade'] ?? '' }}
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Signatures Footer -->
            <div style="display: flex; justify-content: space-between; align-items: flex-end; padding: 48px 34px 4px 34px; font-size: 15px; font-weight: 700;">
                <div style="color: var(--sheet-teal);">Class Teacher</div>
                <div style="color: #6b7280;">Head Master</div>
            </div>
        </div>
    </div>

</body>
</html>
