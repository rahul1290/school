@php
    $admission = $marksheet['admission'];
    $session = $marksheet['session'];
    $schoolClass = $marksheet['schoolClass'];
    $enrollment = $marksheet['enrollment'];
    $columns = $marksheet['columns'];
    $subjectRows = $marksheet['subjectRows'];
    $columnTotals = $marksheet['columnTotals'];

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

    $logoFile = public_path('images/logo.png');
    $logoSrc = file_exists($logoFile) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoFile)) : '';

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
    <title>Marksheet - {{ $admission->name }}</title>
    <style>
        body {
            font-family: "Times New Roman", Times, Georgia, serif;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .sheet-frame {
            border: 1.5px solid #2b2f88;
            padding: 14px 16px 18px 16px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .school-title {
            color: #2b2f88;
            font-size: 22px;
            font-weight: bold;
            margin: 0;
        }
        .school-sub {
            color: #e22327;
            font-size: 14px;
            margin: 3px 0 6px 0;
        }
        .marksheet-pill {
            background-color: #7f8184;
            color: #ffffff;
            font-size: 15px;
            font-weight: bold;
            padding: 4px 20px;
            border-radius: 14px;
            display: inline-block;
        }
        .session-label {
            color: #6d1e5b;
            font-size: 14px;
            font-weight: bold;
            margin-top: 6px;
        }
        .reg-info {
            color: #0095d9;
            font-size: 11px;
            font-weight: bold;
            line-height: 1.6;
            vertical-align: middle;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            margin-bottom: 14px;
            font-size: 13px;
        }
        .info-table td {
            padding: 5px 4px;
            vertical-align: bottom;
        }
        .field-label {
            color: #2b2f88;
            font-weight: bold;
            white-space: nowrap;
            width: 1%;
        }
        .field-val {
            border-bottom: 1px solid #2b2f88;
            font-weight: bold;
            color: #111827;
            padding-left: 6px;
        }
        .marks-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .marks-table th,
        .marks-table td {
            border: 1.5px solid #2b2f88;
            padding: 7px 5px;
            text-align: center;
        }
        .subject-col {
            color: #e22327;
            font-weight: bold;
            font-size: 13.5px;
            width: 110px;
        }
        .exam-group-header {
            color: #eb7324;
            font-weight: bold;
            font-size: 14px;
        }
        .sub-header {
            color: #e22327;
            font-weight: bold;
            font-size: 11.5px;
        }
        .max-cell {
            color: #8b542f;
            font-weight: bold;
            font-size: 13px;
        }
        .obtained-cell {
            color: #111827;
            font-weight: bold;
            font-size: 13px;
        }
        .failed-cell {
            color: #e22327;
        }
        .total-label {
            color: #e22327;
            font-weight: bold;
            font-size: 13.5px;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 52px;
        }
        .sig-table td {
            font-size: 13.5px;
            font-weight: bold;
            padding: 0 24px;
        }
    </style>
</head>
<body>
    <div class="sheet-frame">
        <table class="header-table">
            <tr>
                <td style="width: 88px; vertical-align: top;">
                    @if($logoSrc)
                        <img src="{{ $logoSrc }}" alt="Logo" style="width: 80px; height: auto;">
                    @endif
                </td>
                <td style="text-align: center; vertical-align: top;">
                    <div class="school-title">GYANODAY VIDYA NIKETAN</div>
                    <div class="school-sub">DEORBIJA, BEMETARA (C.G.)</div>
                    <div>
                        <span class="marksheet-pill">&nbsp;&nbsp;Marksheet&nbsp;&nbsp;</span>
                    </div>
                    <div class="session-label">Session {{ $sessionLabel }}</div>
                </td>
                <td class="reg-info" style="width: 125px; text-align: left;">
                    <div>Reg. No. - {{ $regNo }}</div>
                    <div>School Code - {{ $schoolCode }}</div>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td class="field-label">Student Name</td>
                <td class="field-val" style="width: 40%;">{{ $admission->name }}</td>
                <td style="width: 12px;"></td>
                <td class="field-label">Class</td>
                <td class="field-val" style="width: 34%;">{{ $classLabel }}</td>
            </tr>
            <tr>
                <td class="field-label">Father's Name</td>
                <td class="field-val">{{ $admission->father_name }}</td>
                <td></td>
                <td class="field-label">Category</td>
                <td class="field-val">{{ $admission->category }}</td>
            </tr>
            <tr>
                <td class="field-label">Mother's Name</td>
                <td class="field-val">{{ $admission->mother_name }}</td>
                <td></td>
                <td class="field-label">Caste</td>
                <td class="field-val">{{ $admission->caste }}</td>
            </tr>
            <tr>
                <td class="field-label">DOB</td>
                <td class="field-val">{{ $dobFormatted }}</td>
                <td></td>
                <td class="field-label">( In words )</td>
                <td class="field-val" style="font-size: 11.5px;">{{ $admission->dob_in_words }}</td>
            </tr>
            <tr>
                <td class="field-label">Roll No.</td>
                <td class="field-val">{{ $rollDisplay }}</td>
                <td></td>
                <td class="field-label">Admission No.</td>
                <td class="field-val">{{ $admissionNoDisplay }}</td>
            </tr>
        </table>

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
                        <td colspan="{{ 1 + (count($columns) * 2) }}" style="padding: 18px; color: #64748b;">
                            No subjects configured for this class yet.
                        </td>
                    </tr>
                @endforelse

                <tr>
                    <td class="total-label">Total</td>
                    @foreach($columns as $colIdx => $col)
                        @php $tot = $columnTotals[$colIdx]; @endphp
                        <td class="max-cell">{{ $tot['has_configured'] ? $fmt($tot['configured_max']) : '' }}</td>
                        <td class="obtained-cell">{{ $tot['has_marks'] ? $fmt($tot['obtained_total']) : '' }}</td>
                    @endforeach
                </tr>

                <tr>
                    <td class="total-label">Grade</td>
                    @foreach($columns as $colIdx => $col)
                        @php $tot = $columnTotals[$colIdx]; @endphp
                        <td class="obtained-cell" style="font-size: 12px; color: #475569;">
                            {{ $tot['percentage'] !== null ? $fmt($tot['percentage']) . '%' : '' }}
                        </td>
                        <td class="obtained-cell" style="color: #2b2f88;">
                            {{ $tot['grade'] ?? '' }}
                        </td>
                    @endforeach
                </tr>
            </tbody>
        </table>

        <table class="sig-table">
            <tr>
                <td style="color: #0e7490; text-align: left;">Class Teacher</td>
                <td style="color: #6b7280; text-align: right;">Head Master</td>
            </tr>
        </table>
    </div>
</body>
</html>
