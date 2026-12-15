<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        AcademicSession::firstOrCreate(
            ['name' => '2026-27'],
            ['is_current' => true, 'status' => 'Active']
        );

        foreach ([
            ['name' => 'Nursery', 'code' => 'Nursery', 'sort_order' => 1],
            ['name' => 'Class 1', 'code' => '1', 'sort_order' => 4],
            ['name' => 'Class 2', 'code' => '2', 'sort_order' => 5],
        ] as $cls) {
            SchoolClass::firstOrCreate(
                ['code' => $cls['code']],
                ['name' => $cls['name'], 'sort_order' => $cls['sort_order'], 'is_active' => true]
            );
        }
    }

    public function test_guest_cannot_access_student_management_or_api(): void
    {
        $this->get(route('admin.students.index'))->assertRedirect(route('login'));
        $this->getJson('/api/v1/students')->assertStatus(401);
    }

    public function test_admin_can_create_filter_edit_and_delete_student(): void
    {
        $admin = User::factory()->create();
        $session = AcademicSession::current() ?: AcademicSession::first();
        $class1 = SchoolClass::where('code', '1')->firstOrFail();
        $class2 = SchoolClass::where('code', '2')->firstOrFail();

        // Create student
        $createRes = $this->actingAs($admin)->post(route('admin.students.store'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'admission_no' => 'SM-TEST-9001',
            'roll_no' => '15',
            'name' => 'Rohan Deshmukh',
            'dob' => '2018-09-05',
            'gender' => 'Male',
            'father_name' => 'Suresh Deshmukh',
            'father_mobile' => '9988776655',
            'status' => 'Approved',
        ]);

        $createRes->assertRedirect(route('admin.students.index'));

        $student = Admission::where('admission_no', 'SM-TEST-9001')->first();
        $this->assertNotNull($student);
        $this->assertSame('1', $student->class);
        $this->assertSame('Fifth of September Two Thousand Eighteen', $student->dob_words);

        $enrollment = StudentEnrollment::where('admission_id', $student->id)
            ->where('academic_session_id', $session->id)
            ->first();
        $this->assertNotNull($enrollment);
        $this->assertSame($class1->id, $enrollment->school_class_id);
        $this->assertSame('15', $enrollment->roll_no);

        // Index & Search
        $this->actingAs($admin)
            ->get(route('admin.students.index', ['search' => 'SM-TEST-9001', 'school_class_id' => $class1->id]))
            ->assertOk()
            ->assertSee('Rohan Deshmukh')
            ->assertSee('SM-TEST-9001');

        // Edit page & Update
        $this->actingAs($admin)->get(route('admin.students.edit', $student))->assertOk();

        $updateRes = $this->actingAs($admin)->put(route('admin.students.update', $student), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class2->id,
            'admission_no' => 'SM-TEST-9001',
            'roll_no' => '22',
            'name' => 'Rohan K. Deshmukh',
            'dob' => '2018-09-05',
            'status' => 'Approved',
        ]);
        $updateRes->assertRedirect(route('admin.students.index'));

        $student->refresh();
        $enrollment->refresh();
        $this->assertSame('Rohan K. Deshmukh', $student->name);
        $this->assertSame('2', $student->class);
        $this->assertSame($class2->id, $enrollment->school_class_id);
        $this->assertSame('22', $enrollment->roll_no);

        // Delete
        $deleteRes = $this->actingAs($admin)->delete(route('admin.students.destroy', $student));
        $deleteRes->assertRedirect(route('admin.students.index'));
        $this->assertNull(Admission::find($student->id));
    }

    public function test_admin_can_download_excel_template_and_export(): void
    {
        $admin = User::factory()->create();

        $templateRes = $this->actingAs($admin)->get(route('admin.students.template'));
        $templateRes->assertOk();
        $templateFile = $templateRes->getFile();
        $loadedTemplate = IOFactory::load($templateFile->getPathname());
        $rows = $loadedTemplate->getActiveSheet()->toArray();
        $this->assertGreaterThanOrEqual(3, count($rows));
        $this->assertSame('Student Name *', $rows[0][3]);

        $exportRes = $this->actingAs($admin)->get(route('admin.students.export'));
        $exportRes->assertOk();
        $loadedExport = IOFactory::load($exportRes->getFile()->getPathname());
        $this->assertNotEmpty($loadedExport->getActiveSheet()->toArray());
    }

    public function test_admin_can_bulk_insert_and_update_students_via_excel(): void
    {
        $admin = User::factory()->create();
        $session = AcademicSession::current() ?: AcademicSession::first();
        $class1 = SchoolClass::where('code', '1')->firstOrFail();

        // Pre-existing student to be updated via Admission No in Excel
        $existing = Admission::create([
            'admission_no' => 'BULK-UPD-101',
            'name' => 'Old Student Name',
            'class' => 'Nursery',
            'academic_session_id' => $session->id,
            'status' => 'Approved',
        ]);

        // Build test Excel workbook in memory -> temp file
        $xlsxFile = $this->makeExcelUpload([
            ['ID', 'Admission No', 'Roll No', 'Student Name *', 'Class *', 'DOB (YYYY-MM-DD)', 'Gender', 'Father Name', 'Father Mobile', 'Status'],
            ['', 'BULK-UPD-101', '7', 'Updated Student Name', 'Class 1', '2019-04-12', 'Female', 'Vikram Patel', '9826100001', 'Approved'],
            ['', 'BULK-NEW-102', '8', 'Ananya Verma', 'Nursery', '2022-01-15', 'Female', 'Rakesh Verma', '9826100002', 'Approved'],
        ], 'students_bulk.xlsx');

        $res = $this->actingAs($admin)->post(route('admin.students.import.store'), [
            'academic_session_id' => $session->id,
            'update_existing' => '1',
            'file' => $xlsxFile,
        ]);

        $res->assertRedirect(route('admin.students.index', ['academic_session_id' => $session->id]));
        $res->assertSessionHas('success');

        $existing->refresh();
        $this->assertSame('Updated Student Name', $existing->name);
        $this->assertSame('1', $existing->class);
        $this->assertSame('Female', $existing->gender);

        $updatedEnrollment = StudentEnrollment::where('admission_id', $existing->id)
            ->where('academic_session_id', $session->id)
            ->first();
        $this->assertNotNull($updatedEnrollment);
        $this->assertSame($class1->id, $updatedEnrollment->school_class_id);
        $this->assertSame('7', $updatedEnrollment->roll_no);

        $inserted = Admission::where('admission_no', 'BULK-NEW-102')->first();
        $this->assertNotNull($inserted);
        $this->assertSame('Ananya Verma', $inserted->name);
        $this->assertSame('Nursery', $inserted->class);
    }

    public function test_excel_import_rolls_back_atomically_on_invalid_row(): void
    {
        $admin = User::factory()->create();
        $session = AcademicSession::current() ?: AcademicSession::first();

        $xlsxFile = $this->makeExcelUpload([
            ['Admission No', 'Student Name *', 'Class *'],
            ['ROLLBACK-OK-1', 'Valid Row Student', '1'],
            ['ROLLBACK-BAD-2', 'Invalid Class Student', 'Class 99'],
        ], 'invalid_bulk.xlsx');

        $res = $this->actingAs($admin)->post(route('admin.students.import.store'), [
            'academic_session_id' => $session->id,
            'update_existing' => '1',
            'file' => $xlsxFile,
        ]);

        $res->assertSessionHasErrors('file');
        $this->assertNull(Admission::where('admission_no', 'ROLLBACK-OK-1')->first());
    }

    public function test_sanctum_api_supports_student_crud_and_excel_import(): void
    {
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);

        $session = AcademicSession::current() ?: AcademicSession::first();
        $class1 = SchoolClass::where('code', '1')->firstOrFail();

        $createRes = $this->postJson('/api/v1/students', [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'admission_no' => 'API-STU-501',
            'roll_no' => '5',
            'name' => 'API Test Student',
        ]);

        $createRes->assertStatus(201)->assertJsonPath('data.admission_no', 'API-STU-501');
        $studentId = $createRes->json('data.id');

        $this->getJson('/api/v1/students?search=API-STU-501')
            ->assertOk()
            ->assertJsonFragment(['admission_no' => 'API-STU-501']);

        $this->putJson("/api/v1/students/{$studentId}", [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'name' => 'API Updated Student',
            'roll_no' => '9',
        ])->assertOk()->assertJsonPath('data.name', 'API Updated Student');

        $xlsxFile = $this->makeExcelUpload([
            ['Admission No', 'Student Name *', 'Class *', 'Roll No'],
            ['API-BULK-502', 'API Bulk Imported', 'Nursery', '3'],
        ], 'api_import.xlsx');

        $this->post('/api/v1/students/import', [
            'academic_session_id' => $session->id,
            'update_existing' => '1',
            'file' => $xlsxFile,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.inserted', 1);

        $this->assertNotNull(Admission::where('admission_no', 'API-BULK-502')->first());

        $this->deleteJson("/api/v1/students/{$studentId}")->assertOk();
        $this->assertNull(Admission::find($studentId));
    }

    protected function makeExcelUpload(array $rows, string $filename): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rIdx => $row) {
            foreach ($row as $cIdx => $val) {
                $sheet->setCellValueByColumnAndRow($cIdx + 1, $rIdx + 1, $val);
            }
        }

        $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('test_xlsx_', true) . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return new UploadedFile(
            $tempPath,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }
}
