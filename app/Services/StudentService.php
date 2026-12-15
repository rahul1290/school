<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentService
{
    /**
     * Canonical Excel columns in template/export order.
     */
    public function getSpreadsheetColumns(): array
    {
        return [
            'id' => 'ID (Leave blank for new student)',
            'admission_no' => 'Admission No',
            'roll_no' => 'Roll No',
            'name' => 'Student Name *',
            'class' => 'Class *',
            'academic_session' => 'Academic Session',
            'dob' => 'DOB (YYYY-MM-DD)',
            'gender' => 'Gender',
            'blood_group' => 'Blood Group',
            'category' => 'Category',
            'caste' => 'Caste',
            'nationality' => 'Nationality',
            'aadhaar_no' => 'Aadhaar No',
            'apaar_id' => 'APAAR ID',
            'pen_no' => 'PEN No',
            'bank_account_no' => 'Bank Account No',
            'ifsc_code' => 'IFSC Code',
            'father_name' => 'Father Name',
            'father_mobile' => 'Father Mobile',
            'father_aadhaar' => 'Father Aadhaar',
            'father_occupation' => 'Father Occupation',
            'mother_name' => 'Mother Name',
            'mother_mobile' => 'Mother Mobile',
            'mother_aadhaar' => 'Mother Aadhaar',
            'mother_occupation' => 'Mother Occupation',
            'address_line_1' => 'Address Line 1',
            'address_line_2' => 'Address Line 2',
            'state' => 'State',
            'pin_code' => 'Pin Code',
            'status' => 'Status (Approved/Pending/Rejected)',
            'admission_date' => 'Admission Date (YYYY-MM-DD)',
        ];
    }

    /**
     * Build a reusable filtered student query for Admin Web, Export, and API.
     */
    public function buildListQuery(array $filters = [])
    {
        $query = Admission::with([
            'academicSession',
            'enrollments.schoolClass',
            'enrollments.academicSession',
        ])->withCount('marks');

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('admission_no', 'like', "%{$search}%")
                    ->orWhere('father_name', 'like', "%{$search}%")
                    ->orWhere('father_mobile', 'like', "%{$search}%")
                    ->orWhere('mother_mobile', 'like', "%{$search}%")
                    ->orWhereHas('enrollments', function ($eq) use ($search) {
                        $eq->where('roll_no', 'like', "%{$search}%");
                    });
            });
        }

        $sessionId = ! empty($filters['academic_session_id']) ? (int) $filters['academic_session_id'] : null;
        $schoolClass = ! empty($filters['school_class_id'])
            ? SchoolClass::find((int) $filters['school_class_id'])
            : null;

        if ($sessionId && $schoolClass) {
            $query->where(function ($q) use ($sessionId, $schoolClass) {
                $q->whereHas('enrollments', function ($eq) use ($sessionId, $schoolClass) {
                    $eq->where('academic_session_id', $sessionId)
                        ->where('school_class_id', $schoolClass->id);
                })->orWhere(function ($aq) use ($sessionId, $schoolClass) {
                    $aq->where('academic_session_id', $sessionId)
                        ->where('class', $schoolClass->code);
                });
            });
        } elseif ($sessionId) {
            $query->where(function ($q) use ($sessionId) {
                $q->whereHas('enrollments', function ($eq) use ($sessionId) {
                    $eq->where('academic_session_id', $sessionId);
                })->orWhere('academic_session_id', $sessionId);
            });
        } elseif ($schoolClass) {
            $query->where(function ($q) use ($schoolClass) {
                $q->whereHas('enrollments', function ($eq) use ($schoolClass) {
                    $eq->where('school_class_id', $schoolClass->id);
                })->orWhere('class', $schoolClass->code);
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('id');
    }

    /**
     * Shared validation rules for manual student creation/editing.
     */
    public function validationRules(?int $ignoreAdmissionId = null, bool $isApiStore = false): array
    {
        $uniqueAdm = 'nullable|string|max:50|unique:admissions,admission_no';
        if ($ignoreAdmissionId !== null) {
            $uniqueAdm .= ',' . $ignoreAdmissionId;
        }

        return [
            'admission_no' => $uniqueAdm,
            'name' => 'required|string|max:255',
            'school_class_id' => 'required_without:class|nullable|integer|exists:school_classes,id',
            'class' => 'required_without:school_class_id|nullable|string|max:50',
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'roll_no' => 'nullable|string|max:50',
            'status' => ($isApiStore ? 'sometimes|' : 'required|') . 'in:Approved,Pending,Rejected',
            'dob' => 'nullable|date',
            'gender' => 'nullable|string|max:20',
            'blood_group' => 'nullable|string|max:15',
            'category' => 'nullable|string|max:50',
            'caste' => 'nullable|string|max:100',
            'nationality' => 'nullable|string|max:50',
            'aadhaar_no' => 'nullable|string|max:20',
            'apaar_id' => 'nullable|string|max:50',
            'pen_no' => 'nullable|string|max:50',
            'bank_account_no' => 'nullable|string|max:50',
            'ifsc_code' => 'nullable|string|max:30',
            'prev_school_name' => 'nullable|string|max:255',
            'prev_class' => 'nullable|string|max:50',
            'prev_passing_year' => 'nullable|string|max:20',
            'prev_medium' => 'nullable|string|max:50',
            'prev_board' => 'nullable|string|max:100',
            'father_name' => 'nullable|string|max:255',
            'father_aadhaar' => 'nullable|string|max:20',
            'father_occupation' => 'nullable|string|max:100',
            'father_mobile' => 'nullable|string|max:20',
            'mother_name' => 'nullable|string|max:255',
            'mother_aadhaar' => 'nullable|string|max:20',
            'mother_occupation' => 'nullable|string|max:100',
            'mother_mobile' => 'nullable|string|max:20',
            'address_line_1' => 'nullable|string|max:255',
            'address_line_2' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:100',
            'pin_code' => 'nullable|string|max:20',
            'admission_date' => 'nullable|date',
            'verified_by' => 'nullable|string|max:100',
            'student_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];
    }

    /**
     * Create a new student record and enroll in the selected session & class.
     */
    public function create(array $data, ?UploadedFile $photo = null): Admission
    {
        return DB::transaction(function () use ($data, $photo) {
            $session = $this->resolveSession($data['academic_session_id'] ?? null);
            $schoolClass = $this->resolveSchoolClass($data['school_class_id'] ?? null, $data['class'] ?? null);
            $classCode = $schoolClass ? $schoolClass->code : (string) ($data['class'] ?? '');

            $payload = $this->prepareAdmissionPayload($data, $classCode, $session);

            if ($photo) {
                $payload['student_photo'] = $this->storePhoto($photo);
            }

            $admission = Admission::create($payload);

            if ($session && $schoolClass && $admission->status === 'Approved') {
                $this->upsertEnrollment(
                    $admission,
                    $session,
                    $schoolClass,
                    $data['roll_no'] ?? null,
                    $data['enrollment_status'] ?? 'Active'
                );
            }

            return $admission->load('enrollments');
        });
    }

    /**
     * Update an existing student record and their enrollment.
     */
    public function update(Admission $admission, array $data, ?UploadedFile $photo = null): Admission
    {
        return DB::transaction(function () use ($admission, $data, $photo) {
            $session = $this->resolveSession($data['academic_session_id'] ?? $admission->academic_session_id);
            $schoolClass = $this->resolveSchoolClass($data['school_class_id'] ?? null, $data['class'] ?? $admission->class);
            $classCode = $schoolClass ? $schoolClass->code : (string) ($data['class'] ?? $admission->class);

            $payload = $this->prepareAdmissionPayload($data, $classCode, $session, $admission);

            if ($photo) {
                if ($admission->student_photo && file_exists(public_path($admission->student_photo))) {
                    @unlink(public_path($admission->student_photo));
                }
                $payload['student_photo'] = $this->storePhoto($photo);
            }

            $admission->update($payload);

            if ($session && $schoolClass && $admission->status === 'Approved') {
                $this->upsertEnrollment(
                    $admission,
                    $session,
                    $schoolClass,
                    $data['roll_no'] ?? null,
                    $data['enrollment_status'] ?? 'Active'
                );
            }

            return $admission->load('enrollments');
        });
    }

    /**
     * Remove a student record and uploaded photo.
     */
    public function delete(Admission $admission): void
    {
        DB::transaction(function () use ($admission) {
            if ($admission->student_photo && file_exists(public_path($admission->student_photo))) {
                @unlink(public_path($admission->student_photo));
            }
            $admission->delete();
        });
    }

    /**
     * Build a downloadable XLSX template or full student export.
     */
    public function buildSpreadsheet(?iterable $students = null, ?AcademicSession $session = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Students');

        $columns = $this->getSpreadsheetColumns();
        $colKeys = array_keys($columns);
        $colLabels = array_values($columns);

        // Header Row (Row 1 uses machine-friendly keys? No: readable labels + we normalize both labels & keys on import!)
        foreach ($colLabels as $index => $label) {
            $cell = Coordinate::stringFromColumnIndex($index + 1) . '1';
            $sheet->setCellValue($cell, $label);
            $sheet->getColumnDimensionByColumn($index + 1)->setAutoSize(true);
        }

        $lastColLetter = Coordinate::stringFromColumnIndex(count($colLabels));
        $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '312E81']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->freezePane('A2');

        $rowNum = 2;
        if ($students !== null) {
            foreach ($students as $student) {
                $enrollment = null;
                if ($session) {
                    $enrollment = $student->enrollments->firstWhere('academic_session_id', $session->id);
                }
                if (! $enrollment) {
                    $enrollment = $student->enrollments->sortByDesc('academic_session_id')->first();
                }

                $rowMap = [
                    'id' => $student->id,
                    'admission_no' => $student->admission_no,
                    'roll_no' => $enrollment ? $enrollment->roll_no : '',
                    'name' => $student->name,
                    'class' => $enrollment && $enrollment->schoolClass ? $enrollment->schoolClass->code : $student->class,
                    'academic_session' => $enrollment && $enrollment->academicSession ? $enrollment->academicSession->name : ($session ? $session->name : ''),
                    'dob' => $student->dob,
                    'gender' => $student->gender,
                    'blood_group' => $student->blood_group,
                    'category' => $student->category,
                    'caste' => $student->caste,
                    'nationality' => $student->nationality,
                    'aadhaar_no' => $student->aadhaar_no,
                    'apaar_id' => $student->apaar_id,
                    'pen_no' => $student->pen_no,
                    'bank_account_no' => $student->bank_account_no,
                    'ifsc_code' => $student->ifsc_code,
                    'father_name' => $student->father_name,
                    'father_mobile' => $student->father_mobile,
                    'father_aadhaar' => $student->father_aadhaar,
                    'father_occupation' => $student->father_occupation,
                    'mother_name' => $student->mother_name,
                    'mother_mobile' => $student->mother_mobile,
                    'mother_aadhaar' => $student->mother_aadhaar,
                    'mother_occupation' => $student->mother_occupation,
                    'address_line_1' => $student->address_line_1,
                    'address_line_2' => $student->address_line_2,
                    'state' => $student->state,
                    'pin_code' => $student->pin_code,
                    'status' => $student->status,
                    'admission_date' => $student->admission_date,
                ];

                foreach ($colKeys as $colIdx => $key) {
                    $cell = Coordinate::stringFromColumnIndex($colIdx + 1) . $rowNum;
                    $sheet->setCellValue($cell, $rowMap[$key] ?? '');
                }
                $rowNum++;
            }
        } else {
            // Sample rows for template
            $sessionName = $session ? $session->name : '2026-27';
            $samples = [
                ['', '1001', '1', 'Aarav Sharma', '1', $sessionName, '2019-05-14', 'Male', 'O+', 'General', 'Sharma', 'Indian', '', '', '', '', '', 'Rajesh Sharma', '9876543210', '', 'Business', 'Sunita Sharma', '9876543211', '', 'Homemaker', 'Main Road, Deorbija', '', 'Chhattisgarh', '491335', 'Approved', '2026-04-05'],
                ['', '1002', '2', 'Priya Verma', 'Nursery', $sessionName, '2022-08-20', 'Female', 'A+', 'OBC', 'Verma', 'Indian', '', '', '', '', '', 'Mahesh Verma', '9876500001', '', 'Farmer', 'Kavita Verma', '9876500002', '', 'Homemaker', 'Ward 4, Bemetara', '', 'Chhattisgarh', '491335', 'Approved', '2026-04-06'],
            ];
            foreach ($samples as $sample) {
                foreach ($sample as $colIdx => $value) {
                    $cell = Coordinate::stringFromColumnIndex($colIdx + 1) . $rowNum;
                    $sheet->setCellValue($cell, $value);
                }
                $rowNum++;
            }
        }

        return $spreadsheet;
    }

    /**
     * Save spreadsheet to a temporary file path and return it.
     */
    public function writeTempXlsx(Spreadsheet $spreadsheet): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'students_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * Bulk insert or update students from an uploaded Excel (.xlsx/.xls) or CSV file.
     */
    public function importFromSpreadsheet(
        UploadedFile $file,
        AcademicSession $defaultSession,
        bool $updateExisting = true
    ): array {
        try {
            $spreadsheet = IOFactory::load($file->getPathname());
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'file' => 'Could not read the uploaded spreadsheet file. Please upload a valid .xlsx, .xls, or .csv file.',
            ]);
        }

        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, true, false);

        if (count($rawRows) < 2) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file has no student data rows.',
            ]);
        }

        $headerRow = array_shift($rawRows);
        $colMap = $this->mapHeaders($headerRow);

        if (! isset($colMap['name']) || ! isset($colMap['class'])) {
            throw ValidationException::withMessages([
                'file' => 'The spreadsheet must include "Student Name" (name) and "Class" (class) columns. Please download and use the sample template.',
            ]);
        }

        $classesByKey = $this->buildClassLookup();
        $sessionsByName = AcademicSession::all()->keyBy(function (AcademicSession $s) {
            return strtolower(trim($s->name));
        });

        $errors = [];
        $parsedRows = [];
        $seenIds = [];
        $seenAdmissionNos = [];

        foreach ($rawRows as $rowIdx => $rawRow) {
            $excelRowNumber = $rowIdx + 2;

            // Skip completely blank rows
            $nonEmpty = array_filter($rawRow, function ($v) {
                return trim((string) $v) !== '';
            });
            if (empty($nonEmpty)) {
                continue;
            }

            $row = $this->extractRowValues($rawRow, $colMap);

            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                $errors[] = "Row {$excelRowNumber}: Student Name is required.";
                continue;
            }

            $rawClass = trim((string) ($row['class'] ?? ''));
            $schoolClass = $this->matchSchoolClass($rawClass, $classesByKey);
            if (! $schoolClass) {
                $errors[] = "Row {$excelRowNumber} ({$name}): Invalid Class '{$rawClass}'. Use Nursery, LKG, UKG, or 1–12.";
                continue;
            }

            $targetSession = $defaultSession;
            if (! empty($row['academic_session'])) {
                $sessKey = strtolower(trim((string) $row['academic_session']));
                if (! $sessionsByName->has($sessKey)) {
                    $errors[] = "Row {$excelRowNumber} ({$name}): Academic Session '{$row['academic_session']}' does not exist.";
                    continue;
                }
                $targetSession = $sessionsByName->get($sessKey);
            }

            $dob = null;
            if (isset($row['dob']) && trim((string) $row['dob']) !== '') {
                $dob = $this->parseDateValue($row['dob']);
                if ($dob === null) {
                    $errors[] = "Row {$excelRowNumber} ({$name}): Invalid DOB '{$row['dob']}'. Use YYYY-MM-DD or DD-MM-YYYY.";
                    continue;
                }
            }

            $admissionDate = null;
            if (isset($row['admission_date']) && trim((string) $row['admission_date']) !== '') {
                $admissionDate = $this->parseDateValue($row['admission_date']);
                if ($admissionDate === null) {
                    $errors[] = "Row {$excelRowNumber} ({$name}): Invalid Admission Date '{$row['admission_date']}'.";
                    continue;
                }
            }

            $bloodGroup = isset($row['blood_group']) && trim((string) $row['blood_group']) !== ''
                ? strtoupper(trim((string) $row['blood_group']))
                : null;
            if ($bloodGroup !== null && ! in_array($bloodGroup, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true)) {
                $errors[] = "Row {$excelRowNumber} ({$name}): Invalid Blood Group '{$bloodGroup}'.";
                continue;
            }

            $status = isset($row['status']) && trim((string) $row['status']) !== ''
                ? ucfirst(strtolower(trim((string) $row['status'])))
                : 'Approved';
            if (! in_array($status, ['Pending', 'Approved', 'Rejected'], true)) {
                $errors[] = "Row {$excelRowNumber} ({$name}): Status must be Approved, Pending, or Rejected.";
                continue;
            }

            $idVal = isset($row['id']) && trim((string) $row['id']) !== '' ? (int) $row['id'] : null;
            if ($idVal !== null) {
                if (isset($seenIds[$idVal])) {
                    $errors[] = "Row {$excelRowNumber} ({$name}): Duplicate Student ID '{$idVal}' in uploaded file.";
                    continue;
                }
                $seenIds[$idVal] = true;
            }

            $admNo = isset($row['admission_no']) && trim((string) $row['admission_no']) !== ''
                ? trim((string) $row['admission_no'])
                : null;
            if ($admNo !== null) {
                $admNoKey = strtolower($admNo);
                if (isset($seenAdmissionNos[$admNoKey])) {
                    $errors[] = "Row {$excelRowNumber} ({$name}): Duplicate Admission No '{$admNo}' in uploaded file.";
                    continue;
                }
                $seenAdmissionNos[$admNoKey] = true;
            }

            $row['name'] = $name;
            $row['dob'] = $dob;
            $row['admission_date'] = $admissionDate;
            $row['blood_group'] = $bloodGroup;
            $row['status'] = $status;
            $row['admission_no'] = $admNo;

            $parsedRows[] = [
                'excel_row' => $excelRowNumber,
                'id' => $idVal,
                'data' => $row,
                'school_class' => $schoolClass,
                'session' => $targetSession,
            ];
        }

        if (empty($parsedRows) && empty($errors)) {
            $errors[] = 'No non-empty student rows found in the uploaded spreadsheet.';
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return DB::transaction(function () use ($parsedRows, $updateExisting) {
            $inserted = 0;
            $updated = 0;
            $skipped = 0;

            foreach ($parsedRows as $item) {
                $row = $item['data'];
                $schoolClass = $item['school_class'];
                $session = $item['session'];
                $existing = null;

                if ($item['id']) {
                    $existing = Admission::find($item['id']);
                    if (! $existing) {
                        throw ValidationException::withMessages([
                            'file' => "Row {$item['excel_row']}: Student ID #{$item['id']} was not found.",
                        ]);
                    }
                } elseif ($row['admission_no']) {
                    $existing = Admission::where('admission_no', $row['admission_no'])->first();
                }

                if ($existing) {
                    if (! $updateExisting) {
                        $skipped++;
                        continue;
                    }

                    $payload = $this->prepareAdmissionPayload($row, $schoolClass->code, $session, $existing);
                    $existing->update($payload);

                    if ($existing->status === 'Approved') {
                        $this->upsertEnrollment($existing, $session, $schoolClass, $row['roll_no'] ?? null, 'Active');
                    }
                    $updated++;
                } else {
                    $payload = $this->prepareAdmissionPayload($row, $schoolClass->code, $session);
                    $admission = Admission::create($payload);

                    if ($admission->status === 'Approved') {
                        $this->upsertEnrollment($admission, $session, $schoolClass, $row['roll_no'] ?? null, 'Active');
                    }
                    $inserted++;
                }
            }

            return [
                'inserted' => $inserted,
                'updated' => $updated,
                'skipped' => $skipped,
            ];
        });
    }

    protected function prepareAdmissionPayload(
        array $data,
        string $classCode,
        ?AcademicSession $session,
        ?Admission $existing = null
    ): array {
        $fields = [
            'admission_no',
            'name',
            'dob',
            'blood_group',
            'category',
            'caste',
            'gender',
            'nationality',
            'aadhaar_no',
            'apaar_id',
            'pen_no',
            'bank_account_no',
            'ifsc_code',
            'prev_school_name',
            'prev_class',
            'prev_passing_year',
            'prev_medium',
            'prev_board',
            'father_name',
            'father_aadhaar',
            'father_occupation',
            'father_mobile',
            'mother_name',
            'mother_aadhaar',
            'mother_occupation',
            'mother_mobile',
            'address_line_1',
            'address_line_2',
            'state',
            'pin_code',
            'admission_date',
            'verified_by',
        ];

        $payload = [
            'class' => $classCode,
            'academic_session_id' => $session ? $session->id : ($existing ? $existing->academic_session_id : null),
            'status' => $data['status'] ?? ($existing ? $existing->status : 'Approved'),
        ];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $val = $data[$field];
                $payload[$field] = ($val !== null && trim((string) $val) !== '') ? trim((string) $val) : null;
            }
        }

        // Auto-compute dob_words accurately when dob is provided
        $dobForWords = array_key_exists('dob', $payload) ? $payload['dob'] : ($existing ? $existing->dob : null);
        if (! empty($dobForWords)) {
            $temp = new Admission(['dob' => $dobForWords]);
            $payload['dob_words'] = $temp->dob_in_words;
        } elseif (array_key_exists('dob', $payload) && $payload['dob'] === null) {
            $payload['dob_words'] = null;
        }

        return $payload;
    }

    protected function upsertEnrollment(
        Admission $admission,
        AcademicSession $session,
        SchoolClass $schoolClass,
        ?string $rollNo = null,
        string $status = 'Active'
    ): StudentEnrollment {
        $existing = StudentEnrollment::where('admission_id', $admission->id)
            ->where('academic_session_id', $session->id)
            ->first();

        $resolvedRollNo = ($rollNo !== null && trim($rollNo) !== '')
            ? trim($rollNo)
            : ($existing && $existing->roll_no ? $existing->roll_no : ($admission->admission_no ?: null));

        return StudentEnrollment::updateOrCreate(
            [
                'admission_id' => $admission->id,
                'academic_session_id' => $session->id,
            ],
            [
                'school_class_id' => $schoolClass->id,
                'roll_no' => $resolvedRollNo,
                'status' => $status,
            ]
        );
    }

    protected function storePhoto(UploadedFile $file): string
    {
        $dir = public_path('uploads/photos');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($dir, $filename);

        return 'uploads/photos/' . $filename;
    }

    protected function resolveSession($sessionId): ?AcademicSession
    {
        if (! empty($sessionId)) {
            return AcademicSession::find((int) $sessionId);
        }

        return AcademicSession::current();
    }

    protected function resolveSchoolClass($schoolClassId = null, $classCodeOrName = null): ?SchoolClass
    {
        if (! empty($schoolClassId)) {
            $byId = SchoolClass::find((int) $schoolClassId);
            if ($byId) {
                return $byId;
            }
        }

        if (empty($classCodeOrName)) {
            return null;
        }

        return $this->matchSchoolClass((string) $classCodeOrName, $this->buildClassLookup());
    }

    protected function buildClassLookup(): array
    {
        $map = [];
        foreach (SchoolClass::all() as $cls) {
            $code = strtolower(trim($cls->code));
            $name = strtolower(trim($cls->name));
            $map[$code] = $cls;
            $map[$name] = $cls;
            $map['class ' . $code] = $cls;

            if (is_numeric($code)) {
                $num = (int) $code;
                $suffixes = [1 => 'st', 2 => 'nd', 3 => 'rd'];
                $suffix = $suffixes[$num] ?? 'th';
                $map[$num . $suffix] = $cls;
                $map['class ' . $num . $suffix] = $cls;
            }
        }

        return $map;
    }

    protected function matchSchoolClass(string $rawClass, array $lookup): ?SchoolClass
    {
        $normalized = strtolower(trim($rawClass));
        $normalized = preg_replace('/\s+/', ' ', $normalized);

        return $lookup[$normalized] ?? null;
    }

    protected function mapHeaders(array $headerRow): array
    {
        $aliases = [
            'id' => 'id',
            'studentid' => 'id',
            'admissionno' => 'admission_no',
            'admissionnumber' => 'admission_no',
            'rollno' => 'roll_no',
            'rollnumber' => 'roll_no',
            'name' => 'name',
            'studentname' => 'name',
            'fullname' => 'name',
            'class' => 'class',
            'classname' => 'class',
            'academicsession' => 'academic_session',
            'session' => 'academic_session',
            'dob' => 'dob',
            'dateofbirth' => 'dob',
            'dobyyyymmdd' => 'dob',
            'gender' => 'gender',
            'sex' => 'gender',
            'bloodgroup' => 'blood_group',
            'category' => 'category',
            'caste' => 'caste',
            'nationality' => 'nationality',
            'aadhaarno' => 'aadhaar_no',
            'aadharno' => 'aadhaar_no',
            'aadhaar' => 'aadhaar_no',
            'apaarid' => 'apaar_id',
            'penno' => 'pen_no',
            'bankaccountno' => 'bank_account_no',
            'ifsccode' => 'ifsc_code',
            'fathername' => 'father_name',
            'fathersname' => 'father_name',
            'fathermobile' => 'father_mobile',
            'fathersmobile' => 'father_mobile',
            'mobileno' => 'father_mobile',
            'mobile' => 'father_mobile',
            'fatheraadhaar' => 'father_aadhaar',
            'fatheroccupation' => 'father_occupation',
            'mothername' => 'mother_name',
            'mothersname' => 'mother_name',
            'mothermobile' => 'mother_mobile',
            'motheraadhaar' => 'mother_aadhaar',
            'motheroccupation' => 'mother_occupation',
            'addressline1' => 'address_line_1',
            'address' => 'address_line_1',
            'addressline2' => 'address_line_2',
            'state' => 'state',
            'pincode' => 'pin_code',
            'pin' => 'pin_code',
            'status' => 'status',
            'statusapprovedpendingrejected' => 'status',
            'admissiondate' => 'admission_date',
            'admissiondateyyyymmdd' => 'admission_date',
        ];

        $map = [];
        foreach ($headerRow as $colIndex => $rawHeader) {
            $clean = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $rawHeader));
            // Handle headers like "dobyyyymmdd" or "studentname"
            if (isset($aliases[$clean])) {
                $map[$aliases[$clean]] = $colIndex;
            }
        }

        return $map;
    }

    protected function extractRowValues(array $rawRow, array $colMap): array
    {
        $row = [];
        foreach ($colMap as $field => $colIndex) {
            $row[$field] = $rawRow[$colIndex] ?? null;
        }

        return $row;
    }

    protected function parseDateValue($value): ?string
    {
        if (is_numeric($value) && (float) $value > 1000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }

        $formats = ['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'm/d/Y', 'd.m.Y'];
        foreach ($formats as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $str);
                if ($dt && $dt->format($format) === $str) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // try next format
            }
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
