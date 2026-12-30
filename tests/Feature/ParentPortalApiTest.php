<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\ExamType;
use App\Models\ParentAccount;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\StudentMark;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentPortalApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('parent_accounts')) {
            $this->markTestSkipped('Parent accounts migration has not been executed.');
        }

        AcademicSession::firstOrCreate(
            ['name' => '2026-27'],
            ['is_current' => true, 'status' => 'Active']
        );

        SchoolClass::firstOrCreate(
            ['code' => '1'],
            ['name' => 'Class 1', 'sort_order' => 4, 'is_active' => true]
        );
    }

    protected function createStudentFixture(array $overrides = []): Admission
    {
        $session = AcademicSession::current() ?: AcademicSession::first();
        $schoolClass = SchoolClass::where('code', '1')->firstOrFail();

        $defaults = [
            'academic_session_id' => $session->id,
            'name' => 'Aarav Sharma',
            'class' => $schoolClass->code,
            'dob' => '2018-05-14',
            'dob_words' => 'Fourteenth of May Two Thousand Eighteen',
            'category' => 'General',
            'caste' => 'General',
            'gender' => 'Male',
            'nationality' => 'Indian',
            'aadhaar_no' => '123412341234',
            'apaar_id' => 'AP123',
            'pen_no' => 'PEN123',
            'bank_account_no' => 'ACC123',
            'father_name' => 'Rajesh Sharma',
            'father_aadhaar' => '111122223333',
            'father_occupation' => 'Farmer',
            'father_mobile' => '9876500111',
            'mother_name' => 'Sunita Sharma',
            'mother_aadhaar' => '444455556666',
            'mother_occupation' => 'Homemaker',
            'mother_mobile' => '9876500222',
            'address_line_1' => 'Main Road, Deorbija',
            'state' => 'Chhattisgarh',
            'pin_code' => '491335',
            'status' => 'Approved',
            'admission_no' => 'ADM-' . uniqid(),
            'admission_date' => '2026-04-01',
        ];

        return Admission::create(array_merge($defaults, $overrides));
    }

    public function test_parent_can_verify_login_with_mobile_and_dob_or_admission_no_and_multi_child_support(): void
    {
        $child1 = $this->createStudentFixture([
            'name' => 'Ananya Verma',
            'admission_no' => 'GVN-501',
            'dob' => '2018-08-21',
            'father_name' => 'Mahesh Verma',
            'father_mobile' => '9811122233',
            'mother_mobile' => '9811122244',
        ]);

        $child2 = $this->createStudentFixture([
            'name' => 'Rohan Verma',
            'admission_no' => 'GVN-502',
            'dob' => '2016-03-11',
            'father_name' => 'Mahesh Verma',
            'father_mobile' => '9811122233',
            'mother_mobile' => '9811122244',
        ]);

        // Unapproved child with same mobile must NOT be returned
        $this->createStudentFixture([
            'name' => 'Pending Child',
            'admission_no' => 'GVN-503',
            'father_mobile' => '9811122233',
            'status' => 'Pending',
        ]);

        // Wrong DOB returns 422
        $this->postJson('/api/v1/parent/auth/login-verify', [
            'mobile' => '+91 98111 22233',
            'verification_type' => 'dob',
            'verification_value' => '2020-01-01',
        ])->assertStatus(422);

        // Correct mobile (+91 formatted) + DD-MM-YYYY DOB logs in and returns both Approved siblings
        $res = $this->postJson('/api/v1/parent/auth/login-verify', [
            'mobile' => '+91 98111-22233',
            'verification_type' => 'dob',
            'verification_value' => '21-08-2018',
            'device_name' => 'Pixel Phone',
        ]);

        $res->assertOk()
            ->assertJsonPath('data.has_pin', false)
            ->assertJsonPath('data.parent.parent_name', 'Mahesh Verma')
            ->assertJsonCount(2, 'data.children')
            ->assertJsonFragment(['id' => $child1->id, 'name' => 'Ananya Verma'])
            ->assertJsonFragment(['id' => $child2->id, 'name' => 'Rohan Verma'])
            ->assertJsonMissing(['name' => 'Pending Child']);

        $token = $res->json('data.token');
        $this->assertNotEmpty($token);

        // Verify mother mobile + admission_no login also works
        $this->postJson('/api/v1/parent/auth/login-verify', [
            'mobile' => '9811122244',
            'verification_type' => 'admission_no',
            'verification_value' => 'GVN-502',
        ])->assertOk()
            ->assertJsonFragment(['id' => $child2->id]);

        // Set 4-digit PIN and log in via PIN endpoint
        $this->withToken($token)
            ->postJson('/api/v1/parent/auth/set-pin', [
                'pin' => '4589',
                'pin_confirmation' => '4589',
            ])->assertOk()
            ->assertJsonPath('data.has_pin', true);

        // Wrong PIN rejected
        $this->postJson('/api/v1/parent/auth/login', [
            'mobile' => '9811122233',
            'pin' => '9999',
        ])->assertStatus(401);

        // Correct PIN logs in
        $pinRes = $this->postJson('/api/v1/parent/auth/login', [
            'mobile' => '9811122233',
            'pin' => '4589',
        ])->assertOk()
            ->assertJsonPath('data.has_pin', true);

        $pinToken = $pinRes->json('data.token');

        $this->withToken($pinToken)
            ->getJson('/api/v1/parent/me')
            ->assertOk()
            ->assertJsonCount(2, 'data.children');

        $this->withToken($pinToken)
            ->postJson('/api/v1/parent/auth/logout')
            ->assertOk();
    }

    public function test_sanctum_role_isolation_and_child_ownership_boundaries(): void
    {
        $ownChild = $this->createStudentFixture([
            'name' => 'Parent Child',
            'father_mobile' => '9822233344',
        ]);
        $otherChild = $this->createStudentFixture([
            'name' => 'Other Family Child',
            'father_mobile' => '9899988877',
        ]);

        $parent = ParentAccount::create([
            'mobile' => '9822233344',
            'parent_name' => 'Own Parent',
            'is_active' => true,
        ]);

        Sanctum::actingAs($parent);

        // Parent token blocked from Admin routes (403)
        $this->getJson('/api/v1/students')->assertStatus(403);
        $this->getJson('/api/v1/marks-entry')->assertStatus(403);

        // Parent blocked from viewing another family's child (403)
        $this->getJson('/api/v1/parent/children/' . $otherChild->id . '/overview')->assertStatus(403);
        $this->getJson('/api/v1/parent/children/' . $otherChild->id . '/progress')->assertStatus(403);

        // Own child works
        $this->getJson('/api/v1/parent/children/' . $ownChild->id . '/overview')->assertOk();

        // Admin User blocked from parent-only route (403), still allowed on Admin routes
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/parent/me')->assertStatus(403);
        $this->getJson('/api/v1/students')->assertOk();
    }

    public function test_parent_receives_published_progress_marksheet_pdf_and_school_hub(): void
    {
        $session = AcademicSession::current() ?: AcademicSession::first();
        $schoolClass = SchoolClass::where('code', '1')->firstOrFail();

        $child = $this->createStudentFixture([
            'name' => 'Kavya Sahu',
            'admission_no' => 'GVN-701',
            'father_mobile' => '9833344455',
        ]);

        StudentEnrollment::updateOrCreate(
            ['admission_id' => $child->id, 'academic_session_id' => $session->id],
            ['school_class_id' => $schoolClass->id, 'roll_no' => '12', 'status' => 'Active']
        );

        $subject = Subject::firstOrCreate(
            ['name' => 'Mathematics'],
            ['code' => 'MATH', 'status' => 'Active']
        );

        $examType = ExamType::firstOrCreate(
            ['code' => 'QUARTERLY'],
            ['name' => 'Quarterly Examination', 'sort_order' => 1, 'status' => 'Active']
        );

        $publishedExam = Exam::create([
            'academic_session_id' => $session->id,
            'school_class_id' => $schoolClass->id,
            'exam_type_id' => $examType->id,
            'name' => 'Quarterly Examination',
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-10',
            'status' => 'Active',
        ]);

        $publishedExamSubject = ExamSubject::create([
            'exam_id' => $publishedExam->id,
            'subject_id' => $subject->id,
            'max_marks' => 100,
            'pass_marks' => 33,
            'is_grading_enabled' => true,
        ]);

        StudentMark::create([
            'academic_session_id' => $session->id,
            'school_class_id' => $schoolClass->id,
            'exam_id' => $publishedExam->id,
            'exam_subject_id' => $publishedExamSubject->id,
            'subject_id' => $subject->id,
            'admission_id' => $child->id,
            'max_marks' => 100,
            'obtained_marks' => 92,
            'attendance_status' => 'Present',
            'status' => 'Published',
        ]);

        // Create a Draft exam that MUST NOT be exposed to parents
        $draftType = ExamType::firstOrCreate(
            ['code' => 'UNIT_TEST_PARENT'],
            ['name' => 'Unit Test Draft', 'sort_order' => 5, 'status' => 'Active']
        );

        $draftExam = Exam::create([
            'academic_session_id' => $session->id,
            'school_class_id' => $schoolClass->id,
            'exam_type_id' => $draftType->id,
            'name' => 'Unit Test Draft',
            'status' => 'Active',
        ]);

        $draftExamSubject = ExamSubject::create([
            'exam_id' => $draftExam->id,
            'subject_id' => $subject->id,
            'max_marks' => 50,
            'pass_marks' => 17,
        ]);

        StudentMark::create([
            'academic_session_id' => $session->id,
            'school_class_id' => $schoolClass->id,
            'exam_id' => $draftExam->id,
            'exam_subject_id' => $draftExamSubject->id,
            'subject_id' => $subject->id,
            'admission_id' => $child->id,
            'max_marks' => 50,
            'obtained_marks' => 45,
            'attendance_status' => 'Present',
            'status' => 'Draft',
        ]);

        $parent = ParentAccount::create([
            'mobile' => '9833344455',
            'parent_name' => 'Rajesh Sahu',
            'is_active' => true,
        ]);
        Sanctum::actingAs($parent);

        // Overview shows published Quarterly Examination only
        $this->getJson('/api/v1/parent/children/' . $child->id . '/overview')
            ->assertOk()
            ->assertJsonPath('data.stats.published_exams_count', 1)
            ->assertJsonPath('data.latest_exam.exam_name', 'Quarterly Examination')
            ->assertJsonPath('data.latest_exam.percentage', 92)
            ->assertJsonFragment(['subject_name' => 'Mathematics', 'obtained_marks' => 92])
            ->assertJsonMissing(['exam_name' => 'Unit Test Draft']);

        // Progress lists only published exam
        $this->getJson('/api/v1/parent/children/' . $child->id . '/progress')
            ->assertOk()
            ->assertJsonCount(1, 'data.exams')
            ->assertJsonPath('data.exams.0.exam_id', $publishedExam->id)
            ->assertJsonMissing(['exam_name' => 'Unit Test Draft']);

        // Marksheet JSON & PDF succeed for published exam, 404 for Draft exam
        $this->getJson('/api/v1/parent/children/' . $child->id . '/marksheet/' . $draftExam->id)
            ->assertStatus(404);

        $marksheetRes = $this->getJson('/api/v1/parent/children/' . $child->id . '/marksheet/' . $publishedExam->id)
            ->assertOk()
            ->assertJsonPath('data.roll_no', '12')
            ->assertJsonFragment(['subject_name' => 'Mathematics']);

        $signedUrl = $marksheetRes->json('data.pdf_download_url');
        $this->assertNotEmpty($signedUrl);
        $signedPdfRes = $this->get($signedUrl);
        $signedPdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $signedPdfRes->headers->get('Content-Type'));

        // Unsigned / tampered signed-marksheet URL is rejected
        $this->get('/api/v1/parent/signed-marksheet/' . $child->id . '/' . $publishedExam->id . '/pdf')
            ->assertStatus(403);

        $pdfRes = $this->get('/api/v1/parent/children/' . $child->id . '/marksheet/' . $publishedExam->id . '/pdf');
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));

        // School Hub returns academics, calendars, facilities, faculties keys
        $this->getJson('/api/v1/parent/school-hub')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'school' => ['name', 'location', 'website_url', 'logo_url'],
                    'calendars',
                    'academics',
                    'facilities',
                    'faculties',
                ],
            ]);
    }
}
