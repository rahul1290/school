<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\GradingRule;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\StudentMark;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcademicExamWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected function createAdminUser(): User
    {
        return User::factory()->create();
    }

    protected function createApprovedStudent(string $name, string $classCode, ?string $admNo = null): Admission
    {
        return Admission::create([
            'name' => $name,
            'class' => $classCode,
            'dob' => '2016-05-10',
            'dob_words' => 'Ten May Two Thousand Sixteen',
            'category' => 'General',
            'caste' => 'Test',
            'gender' => 'Male',
            'nationality' => 'Indian',
            'aadhaar_no' => '123456789012',
            'apaar_id' => 'APAAR12345',
            'father_name' => 'Test Father',
            'father_aadhaar' => '123456789013',
            'father_occupation' => 'Service',
            'father_mobile' => '9876543210',
            'mother_name' => 'Test Mother',
            'mother_aadhaar' => '123456789014',
            'mother_occupation' => 'Homemaker',
            'mother_mobile' => '9876543211',
            'address_line_1' => 'Main Road',
            'state' => 'Chhattisgarh',
            'pin_code' => '491335',
            'status' => 'Approved',
            'admission_no' => $admNo,
        ]);
    }

    public function test_guest_cannot_access_academic_modules(): void
    {
        $this->get('/admin/subjects')->assertRedirect('/login');
        $this->get('/admin/exams')->assertRedirect('/login');
        $this->get('/admin/marks-entry')->assertRedirect('/login');
        $this->get('/admin/results')->assertRedirect('/login');
        $this->getJson('/api/v1/subjects')->assertStatus(401);
    }

    public function test_subject_management_crud_and_duplicate_prevention(): void
    {
        $admin = $this->createAdminUser();
        $class1 = SchoolClass::where('code', '1')->firstOrFail();
        $class2 = SchoolClass::where('code', '2')->firstOrFail();

        // Create subject assigned to multiple classes
        $res = $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'name' => 'Vedic Mathematics',
            'code' => 'VM101',
            'description' => 'Mental math foundation',
            'status' => 'Active',
            'class_ids' => [$class1->id, $class2->id],
        ]);
        $res->assertRedirect(route('admin.subjects.index'));

        $subject = Subject::where('name', 'Vedic Mathematics')->firstOrFail();
        $this->assertCount(2, $subject->classes);

        // Duplicate subject name for same class should fail validation
        $dup = $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'name' => 'vedic mathematics',
            'code' => 'VM102',
            'status' => 'Active',
            'class_ids' => [$class1->id],
        ]);
        $dup->assertSessionHasErrors('name');

        // View class-wise & edit
        $this->actingAs($admin)->get(route('admin.subjects.index', ['view' => 'class_wise', 'class_id' => $class1->id]))
            ->assertStatus(200)
            ->assertSee('Vedic Mathematics');

        $this->actingAs($admin)->put(route('admin.subjects.update', $subject), [
            'name' => 'Vedic Math Updated',
            'code' => 'VM101',
            'status' => 'Active',
            'class_ids' => [$class1->id],
        ])->assertRedirect(route('admin.subjects.index'));

        $this->assertDatabaseHas('subjects', ['id' => $subject->id, 'name' => 'Vedic Math Updated']);
        $this->assertCount(1, $subject->fresh()->classes);

        // Delete subject
        $this->actingAs($admin)->delete(route('admin.subjects.destroy', $subject))
            ->assertRedirect(route('admin.subjects.index'));
        $this->assertDatabaseMissing('subjects', ['id' => $subject->id]);
    }

    public function test_full_exam_marks_entry_and_cross_session_results_workflow(): void
    {
        $admin = $this->createAdminUser();
        $session = AcademicSession::current();
        $class1 = SchoolClass::where('code', '1')->firstOrFail();
        $class2 = SchoolClass::where('code', '2')->firstOrFail();

        // 1. Create two subjects for Class 1 (and Class 2)
        $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'name' => 'Test English',
            'code' => 'ENG',
            'status' => 'Active',
            'class_ids' => [$class1->id, $class2->id],
        ])->assertRedirect(route('admin.subjects.index'));

        $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'name' => 'Test Science',
            'code' => 'SCI',
            'status' => 'Active',
            'class_ids' => [$class1->id],
        ])->assertRedirect(route('admin.subjects.index'));

        $eng = Subject::where('name', 'Test English')->firstOrFail();
        $sci = Subject::where('name', 'Test Science')->firstOrFail();

        // 2. Verify default exam types and create a custom exam type
        $quarterly = ExamType::where('name', 'Quarterly Examination')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.exam-types.store'), [
            'name' => 'Monthly Test',
            'code' => 'MONTHLY',
            'allow_multiple' => '1',
            'status' => 'Active',
        ])->assertRedirect(route('admin.exam-types.index'));

        $monthly = ExamType::where('name', 'Monthly Test')->firstOrFail();

        // 3. Create Quarterly Exam with different max marks (English 100, Science 50)
        $this->actingAs($admin)->post(route('admin.exams.store'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_type_id' => $quarterly->id,
            'name' => 'Quarterly Examination',
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-10',
            'status' => 'Active',
            'subjects' => [
                ['subject_id' => $eng->id, 'exam_date' => '2026-08-01', 'max_marks' => 100, 'pass_marks' => 33, 'is_grading_enabled' => 1],
                ['subject_id' => $sci->id, 'exam_date' => '2026-08-03', 'max_marks' => 50, 'pass_marks' => 17, 'is_grading_enabled' => 1],
            ],
        ])->assertRedirect();

        $exam = Exam::where('academic_session_id', $session->id)
            ->where('school_class_id', $class1->id)
            ->where('exam_type_id', $quarterly->id)
            ->firstOrFail();

        // Prevent duplicate Quarterly Examination for same session and class
        $this->actingAs($admin)->post(route('admin.exams.store'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_type_id' => $quarterly->id,
            'status' => 'Active',
            'subjects' => [
                ['subject_id' => $eng->id, 'max_marks' => 100, 'is_grading_enabled' => 1],
            ],
        ])->assertSessionHasErrors('exam_type_id');

        // Allow multiple Monthly Tests with distinct titles
        $this->actingAs($admin)->post(route('admin.exams.store'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_type_id' => $monthly->id,
            'name' => 'Monthly Test - July',
            'status' => 'Active',
            'subjects' => [['subject_id' => $eng->id, 'max_marks' => 25, 'is_grading_enabled' => 1]],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.exams.store'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_type_id' => $monthly->id,
            'name' => 'Monthly Test - August',
            'status' => 'Active',
            'subjects' => [['subject_id' => $eng->id, 'max_marks' => 25, 'is_grading_enabled' => 1]],
        ])->assertRedirect();

        // Reject subject not assigned to Class 2
        $this->actingAs($admin)->post(route('admin.exams.store'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class2->id,
            'exam_type_id' => $quarterly->id,
            'status' => 'Active',
            'subjects' => [['subject_id' => $sci->id, 'max_marks' => 50]],
        ])->assertSessionHasErrors('subjects.0.subject_id');

        // 4. Create two approved students in Class 1 (auto-enrolled via Admission::saved)
        $stu1 = $this->createApprovedStudent('Test Topper', '1', 'ADM-T1');
        $stu2 = $this->createApprovedStudent('Test Absent Student', '1', 'ADM-T2');

        $this->assertDatabaseHas('student_enrollments', [
            'admission_id' => $stu1->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
        ]);

        // Load marks entry page & verify both students appear
        $this->actingAs($admin)->get(route('admin.marks.index', [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
        ]))->assertStatus(200)
          ->assertSee('Test Topper')
          ->assertSee('Test Absent Student');

        // Reject marks exceeding max marks (55 > 50)
        $this->actingAs($admin)->post(route('admin.marks.save'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
            'action' => 'draft',
            'entries' => [
                ['admission_id' => $stu1->id, 'attendance_status' => 'Present', 'obtained_marks' => 55],
                ['admission_id' => $stu2->id, 'attendance_status' => 'Absent', 'obtained_marks' => null],
            ],
        ])->assertSessionHasErrors('entries.0.obtained_marks');

        // Save Draft for Science
        $this->actingAs($admin)->post(route('admin.marks.save'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
            'action' => 'draft',
            'entries' => [
                ['admission_id' => $stu1->id, 'attendance_status' => 'Present', 'obtained_marks' => 45, 'remarks' => 'Good'],
                ['admission_id' => $stu2->id, 'attendance_status' => 'Absent', 'obtained_marks' => null, 'remarks' => 'Sick'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('student_marks', [
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
            'admission_id' => $stu1->id,
            'obtained_marks' => 45.00,
            'grade' => 'A+',
            'status' => 'Draft',
        ]);

        // Edit Draft and Publish Science
        $this->actingAs($admin)->post(route('admin.marks.save'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
            'action' => 'publish',
            'entries' => [
                ['admission_id' => $stu1->id, 'attendance_status' => 'Present', 'obtained_marks' => 46, 'remarks' => 'Very Good'],
                ['admission_id' => $stu2->id, 'attendance_status' => 'Absent', 'obtained_marks' => null, 'remarks' => 'Sick'],
            ],
        ])->assertRedirect();

        $this->assertEquals(2, StudentMark::where('exam_id', $exam->id)->where('subject_id', $sci->id)->where('status', 'Published')->count());

        // Editing published marks directly must fail
        $this->actingAs($admin)->post(route('admin.marks.save'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
            'action' => 'draft',
            'entries' => [
                ['admission_id' => $stu1->id, 'attendance_status' => 'Present', 'obtained_marks' => 48],
            ],
        ])->assertSessionHasErrors('marks');

        // Reopen & republish works
        $this->actingAs($admin)->post(route('admin.marks.reopen'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.marks.save'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
            'action' => 'publish',
            'entries' => [
                ['admission_id' => $stu1->id, 'attendance_status' => 'Present', 'obtained_marks' => 45],
                ['admission_id' => $stu2->id, 'attendance_status' => 'Absent', 'obtained_marks' => null],
            ],
        ])->assertRedirect();

        // Publish English marks too (90/100 for stu1, 80/100 for stu2)
        $this->actingAs($admin)->post(route('admin.marks.save'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
            'subject_id' => $eng->id,
            'action' => 'publish',
            'entries' => [
                ['admission_id' => $stu1->id, 'attendance_status' => 'Present', 'obtained_marks' => 90],
                ['admission_id' => $stu2->id, 'attendance_status' => 'Present', 'obtained_marks' => 80],
            ],
        ])->assertRedirect();

        // 5. Verify Class-wise Results, Subject-wise View, and Marksheet (stu1: 135/150 = 90%, Pass; stu2: 80/150 = 53.33%, Fail due to Absent)
        $this->actingAs($admin)->get(route('admin.results.index', [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
        ]))->assertStatus(200)
          ->assertSee('Test Topper')
          ->assertSee('135 / 150')
          ->assertSee('90%');

        $this->actingAs($admin)->get(route('admin.results.subjectWise', [
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
        ]))->assertStatus(200)->assertSee('Test Topper');

        $this->actingAs($admin)->get(route('admin.results.marksheet', [
            'admission' => $stu1->id,
            'exam' => $exam->id,
        ]))->assertStatus(200)
          ->assertSee('GYANODAY VIDYA NIKETAN')
          ->assertSee('Quarterly')
          ->assertSee('Half Yearly')
          ->assertSee('Annual')
          ->assertSee('Test Topper')
          ->assertSee('135')
          ->assertSee('A+');

        $this->actingAs($admin)->get(route('admin.results.marksheet', [
            'admission' => $stu1->id,
            'exam' => $exam->id,
            'mode' => 'single',
        ]))->assertStatus(200)
          ->assertSee('Quarterly')
          ->assertSee('135');

        $this->actingAs($admin)->get(route('admin.results.sessionMarksheet', [
            'admission' => $stu1->id,
            'academicSession' => $session->id,
        ]))->assertStatus(200)
          ->assertSee('DEORBIJA, BEMETARA (C.G.)')
          ->assertSee('Class Teacher')
          ->assertSee('Head Master');

        // 6. Verify historical results stay accessible after promoting student to new academic session
        $nextSession = AcademicSession::create([
            'name' => '2027-28',
            'is_current' => false,
            'is_active' => true,
        ]);

        StudentEnrollment::create([
            'admission_id' => $stu1->id,
            'academic_session_id' => $nextSession->id,
            'school_class_id' => $class2->id,
            'roll_no' => '1',
            'status' => 'Active',
        ]);

        $this->actingAs($admin)->get(route('admin.results.studentHistory', [
            'admission_id' => $stu1->id,
        ]))->assertStatus(200)
          ->assertSee('Session ' . $session->name)
          ->assertSee('Quarterly Examination')
          ->assertSee('135');

        // 7. Verify Grading Rule overlap protection
        $this->actingAs($admin)->post(route('admin.grading-rules.store'), [
            'grade' => 'Overlap',
            'min_percentage' => 85,
            'max_percentage' => 95,
            'is_passing' => 1,
            'is_active' => 1,
        ])->assertSessionHasErrors('min_percentage');

        // 8. Verify Sanctum API endpoints
        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/subjects')->assertStatus(200);
        $this->getJson('/api/v1/exam-types')->assertStatus(200);
        $this->getJson('/api/v1/exams')->assertStatus(200);
        $this->getJson('/api/v1/results/class?' . http_build_query([
            'academic_session_id' => $session->id,
            'school_class_id' => $class1->id,
            'exam_id' => $exam->id,
        ]))->assertStatus(200)->assertJsonPath('data.summary.passed_count', 1);
        $this->getJson("/api/v1/results/student/{$stu1->id}/history")
            ->assertStatus(200);
    }

    public function test_bulk_create_all_exam_types_at_once_for_class(): void
    {
        $admin = $this->createAdminUser();
        $session = AcademicSession::current();
        $class3 = SchoolClass::where('code', '3')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'name' => 'Bulk Math',
            'status' => 'Active',
            'class_ids' => [$class3->id],
        ])->assertRedirect(route('admin.subjects.index'));

        $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'name' => 'Bulk Hindi',
            'status' => 'Active',
            'class_ids' => [$class3->id],
        ])->assertRedirect(route('admin.subjects.index'));

        $math = Subject::where('name', 'Bulk Math')->firstOrFail();
        $hindi = Subject::where('name', 'Bulk Hindi')->firstOrFail();
        $allTypes = ExamType::where('status', 'Active')->pluck('id')->all();

        // Bulk create all exam types at once for Class 3
        $this->actingAs($admin)->post(route('admin.exams.store'), [
            'creation_mode' => 'bulk',
            'academic_session_id' => $session->id,
            'school_class_id' => $class3->id,
            'exam_type_ids' => $allTypes,
            'skip_existing' => '1',
            'status' => 'Active',
            'subjects' => [
                ['subject_id' => $math->id, 'max_marks' => 100, 'pass_marks' => 33, 'is_grading_enabled' => 1],
                ['subject_id' => $hindi->id, 'max_marks' => 100, 'pass_marks' => 33, 'is_grading_enabled' => 1],
            ],
        ])->assertRedirect();

        $this->assertEquals(
            count($allTypes),
            Exam::where('academic_session_id', $session->id)->where('school_class_id', $class3->id)->count()
        );

        // Re-submitting with a new custom exam type + skip_existing=1 skips existing and creates only the new one
        $custom = ExamType::create([
            'name' => 'Practical Exam',
            'code' => 'PRACTICAL',
            'allow_multiple' => false,
            'status' => 'Active',
            'sort_order' => 99,
        ]);

        $this->actingAs($admin)->post(route('admin.exams.store'), [
            'creation_mode' => 'bulk',
            'academic_session_id' => $session->id,
            'school_class_id' => $class3->id,
            'exam_type_ids' => array_merge($allTypes, [$custom->id]),
            'skip_existing' => '1',
            'status' => 'Active',
            'subjects' => [
                ['subject_id' => $math->id, 'max_marks' => 50, 'pass_marks' => 17, 'is_grading_enabled' => 1],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('exams', [
            'academic_session_id' => $session->id,
            'school_class_id' => $class3->id,
            'exam_type_id' => $custom->id,
        ]);

        // Verify marksheet computes accurate DOB in words directly from dob even if dob_words in DB was off by a day
        $stuDob = $this->createApprovedStudent('Dob Words Check', '3', 'ADM-DOB');
        $stuDob->update([
            'dob' => '2023-09-05',
            'dob_words' => 'Fourth of September Two Thousand Twenty Three',
        ]);

        $this->actingAs($admin)->get(route('admin.results.sessionMarksheet', [
            'admission' => $stuDob->id,
            'academicSession' => $session->id,
        ]))->assertStatus(200)
          ->assertSee('05-09-2023')
          ->assertSee('Fifth of September Two Thousand Twenty Three')
          ->assertDontSee('Fourth of September');
    }
}
