<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\ExamType;
use App\Models\GradingRule;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\StudentMark;
use App\Models\Subject;
use App\Models\User;
use App\Services\SubjectService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PublicResultTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_results_page_auto_selects_current_session(): void
    {
        $session = AcademicSession::firstOrCreate(
            ['name' => '2026-27'],
            ['is_current' => true, 'status' => 'Active']
        );
        AcademicSession::where('id', '!=', $session->id)->update(['is_current' => false]);
        $session->update(['is_current' => true]);

        $response = $this->get(route('public.results.index'));

        $response->assertOk()
            ->assertSee('Student Examination Results')
            ->assertSee('<option value="' . $session->id . '" selected>', false);

        // Homepage shows the Results dropdown with both Exam Results and Our Toppers
        $this->get('/')
            ->assertOk()
            ->assertSee('Exam Results')
            ->assertSee('Our Toppers')
            ->assertSee(route('public.results.index'))
            ->assertSee(route('public.toppers.index'));
    }

    public function test_public_results_displays_top_three_hero_and_roll_no_wise_marks_excluding_drafts(): void
    {
        $session = AcademicSession::firstOrCreate(
            ['name' => '2026-27'],
            ['is_current' => true, 'status' => 'Active']
        );
        AcademicSession::where('id', '!=', $session->id)->update(['is_current' => false]);
        $session->update(['is_current' => true]);

        $class = SchoolClass::firstOrCreate(
            ['code' => '3'],
            ['name' => 'Class 3', 'sort_order' => 6, 'is_active' => true]
        );

        $math = Subject::firstOrCreate(['name' => 'PUB-TEST-MATH'], ['code' => 'PTM', 'status' => 'Active']);
        $sci = Subject::firstOrCreate(['name' => 'PUB-TEST-SCI'], ['code' => 'PTS', 'status' => 'Active']);

        $examType = ExamType::firstOrCreate(
            ['code' => 'ANNUAL_PUB_TEST'],
            ['name' => 'Annual Pub Test', 'sort_order' => 50, 'is_active' => true]
        );

        $exam = Exam::create([
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'exam_type_id' => $examType->id,
            'name' => 'Annual Examination (Test)',
            'status' => 'Active',
        ]);

        $mathExamSubject = ExamSubject::create([
            'exam_id' => $exam->id,
            'subject_id' => $math->id,
            'max_marks' => 100,
            'pass_marks' => 33,
            'is_grading_enabled' => true,
        ]);

        $sciExamSubject = ExamSubject::create([
            'exam_id' => $exam->id,
            'subject_id' => $sci->id,
            'max_marks' => 100,
            'pass_marks' => 33,
            'is_grading_enabled' => true,
        ]);

        GradingRule::firstOrCreate(
            ['grade' => 'A+'],
            ['min_percentage' => 90, 'max_percentage' => 100, 'is_passing' => true, 'is_active' => true]
        );
        GradingRule::firstOrCreate(
            ['grade' => 'A'],
            ['min_percentage' => 75, 'max_percentage' => 89.99, 'is_passing' => true, 'is_active' => true]
        );
        GradingRule::firstOrCreate(
            ['grade' => 'B'],
            ['min_percentage' => 60, 'max_percentage' => 74.99, 'is_passing' => true, 'is_active' => true]
        );

        // Create 4 students with non-sequential percentages vs roll numbers to verify BOTH
        // Top 3 ordering AND roll-number ordering in the table!
        $studentsSpec = [
            ['roll' => '10', 'adm' => 'PUB-010', 'name' => 'Vikram Roll Ten', 'photo' => 'uploads/photos/vikram.jpg', 'math' => 96, 'sci' => 94, 'status' => 'Published'], // 95% -> Rank 1
            ['roll' => '1',  'adm' => 'PUB-001', 'name' => 'Zoya Roll One',   'photo' => 'uploads/photos/zoya.jpg',   'math' => 65, 'sci' => 65, 'status' => 'Published'], // 65% -> 4th
            ['roll' => '3',  'adm' => 'PUB-003', 'name' => 'Neha Roll Three', 'photo' => 'uploads/photos/neha.jpg',   'math' => 88, 'sci' => 84, 'status' => 'Published'], // 86% -> Rank 2
            ['roll' => '2',  'adm' => 'PUB-002', 'name' => 'Karan Roll Two',  'photo' => null,                        'math' => 78, 'sci' => 76, 'status' => 'Published'], // 77% -> Rank 3
            ['roll' => '5',  'adm' => 'PUB-005', 'name' => 'Draft Student',   'photo' => null,                        'math' => 99, 'sci' => 99, 'status' => 'Draft'],     // Unpublished must stay hidden
        ];

        foreach ($studentsSpec as $spec) {
            $adm = Admission::create([
                'admission_no' => $spec['adm'],
                'name' => $spec['name'],
                'class' => $class->code,
                'academic_session_id' => $session->id,
                'student_photo' => $spec['photo'],
                'status' => 'Approved',
            ]);

            StudentEnrollment::updateOrCreate(
                ['admission_id' => $adm->id, 'academic_session_id' => $session->id],
                ['school_class_id' => $class->id, 'roll_no' => $spec['roll'], 'status' => 'Active']
            );

            StudentMark::create([
                'exam_id' => $exam->id,
                'exam_subject_id' => $mathExamSubject->id,
                'academic_session_id' => $session->id,
                'school_class_id' => $class->id,
                'subject_id' => $math->id,
                'admission_id' => $adm->id,
                'max_marks' => 100,
                'obtained_marks' => $spec['math'],
                'attendance_status' => 'Present',
                'status' => $spec['status'],
            ]);

            StudentMark::create([
                'exam_id' => $exam->id,
                'exam_subject_id' => $sciExamSubject->id,
                'academic_session_id' => $session->id,
                'school_class_id' => $class->id,
                'subject_id' => $sci->id,
                'admission_id' => $adm->id,
                'max_marks' => 100,
                'obtained_marks' => $spec['sci'],
                'attendance_status' => 'Present',
                'status' => $spec['status'],
            ]);
        }

        // Visit /results with only session + class (auto selects latest published exam)
        $response = $this->get(route('public.results.index', [
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
        ]));

        $response->assertOk()
            ->assertSee('Top 3 Performers')
            ->assertSee('uploads/photos/vikram.jpg')
            ->assertSee('uploads/photos/neha.jpg')
            ->assertSee('PUB-TEST-MATH')
            ->assertSee('PUB-TEST-SCI')
            ->assertSee('95.00%')
            ->assertSee('A+');

        $html = $response->getContent();

        // Top 3 Hero appears before the student list
        $heroPos = strpos($html, 'Class Merit Honor Roll');
        $tablePos = strpos($html, 'Class Result Sheet');
        $this->assertNotFalse($heroPos);
        $this->assertNotFalse($tablePos);
        $this->assertTrue($heroPos < $tablePos, 'Hero module must appear above the student list.');

        // Verify Top 3 Hero contains Vikram (1st), Neha (2nd), Karan (3rd) and NOT Zoya (4th)
        $heroHtml = substr($html, $heroPos, $tablePos - $heroPos);
        $this->assertStringContainsString('Vikram Roll Ten', $heroHtml);
        $this->assertStringContainsString('Neha Roll Three', $heroHtml);
        $this->assertStringContainsString('Karan Roll Two', $heroHtml);
        $this->assertStringNotContainsString('Zoya Roll One', $heroHtml);
        $this->assertStringNotContainsString('Draft Student', $heroHtml);

        // Verify Table header has Rank directly after Roll No, and Marksheet links are per student (not class-wide)
        $this->assertStringNotContainsString('window.print()', $html);

        $tableHtml = substr($html, $tablePos);
        $serialHdr = strpos($tableHtml, '>Serial No<');
        $rankHdr = strpos($tableHtml, '>Rank<');
        $nameHdr = strpos($tableHtml, '>Student Name<');
        $this->assertNotFalse($serialHdr);
        $this->assertNotFalse($rankHdr);
        $this->assertNotFalse($nameHdr);
        $this->assertTrue($serialHdr < $rankHdr && $rankHdr < $nameHdr, 'Rank column must follow Serial No column.');
        $this->assertStringContainsString('#4', $tableHtml);
        $this->assertStringNotContainsString('>Marksheet<', $tableHtml);

        $vikram = Admission::where('admission_no', 'PUB-010')->firstOrFail();
        $draftStudent = Admission::where('admission_no', 'PUB-005')->firstOrFail();

        $this->assertStringNotContainsString(route('public.results.marksheet', ['admission' => $vikram->id, 'exam' => $exam->id]), $tableHtml);
        $this->assertStringNotContainsString(route('public.results.studentDownload', ['admission' => $vikram->id, 'exam' => $exam->id]), $tableHtml);

        // Verify Table is sorted by Student Name ascending: Karan -> Neha -> Vikram -> Zoya, and Draft Student is hidden
        $pKaran = strpos($tableHtml, 'Karan Roll Two');
        $pNeha = strpos($tableHtml, 'Neha Roll Three');
        $pVikram = strpos($tableHtml, 'Vikram Roll Ten');
        $pZoya = strpos($tableHtml, 'Zoya Roll One');
        $this->assertTrue($pKaran < $pNeha && $pNeha < $pVikram && $pVikram < $pZoya, 'Table must be ordered by Student Name ascending.');
        $this->assertStringNotContainsString('Draft Student', $tableHtml);
        $this->assertStringNotContainsString('99.00%', $tableHtml);

        // Student-wise public printable marksheet works for published student and hides Download Excel & Include Drafts
        $marksheetRes = $this->get(route('public.results.marksheet', ['admission' => $vikram->id, 'exam' => $exam->id]));
        $marksheetRes->assertOk()
            ->assertSee('Vikram Roll Ten')
            ->assertSee('Print Marksheet')
            ->assertDontSee('Download Excel')
            ->assertDontSee('Include Drafts');

        // Student-wise Download returns a valid PDF marksheet
        $downloadRes = $this->get(route('public.results.studentDownload', ['admission' => $vikram->id, 'exam' => $exam->id]));
        $downloadRes->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $downloadRes->getContent());

        // Draft-only student must return 404 for both public marksheet and download
        $this->get(route('public.results.marksheet', ['admission' => $draftStudent->id, 'exam' => $exam->id]))->assertNotFound();
        $this->get(route('public.results.studentDownload', ['admission' => $draftStudent->id, 'exam' => $exam->id]))->assertNotFound();
    }

    public function test_admin_can_sort_subjects_per_class_and_results_follow_class_subject_order(): void
    {
        $admin = User::factory()->create();

        $session = AcademicSession::firstOrCreate(
            ['name' => '2026-27'],
            ['is_current' => true, 'status' => 'Active']
        );
        AcademicSession::where('id', '!=', $session->id)->update(['is_current' => false]);
        $session->update(['is_current' => true]);

        $class1 = SchoolClass::firstOrCreate(['code' => '1'], ['name' => 'Class 1', 'sort_order' => 4, 'is_active' => true]);
        $class2 = SchoolClass::firstOrCreate(['code' => '2'], ['name' => 'Class 2', 'sort_order' => 5, 'is_active' => true]);

        $subjectService = app(SubjectService::class);
        $hindi = $subjectService->create(['name' => 'SortTest Hindi', 'status' => 'Active', 'class_ids' => [$class1->id, $class2->id]]);
        $english = $subjectService->create(['name' => 'SortTest English', 'status' => 'Active', 'class_ids' => [$class1->id, $class2->id]]);

        // Reorder for Class 1: Hindi = 1, English = 2
        $this->actingAs($admin)->post(route('admin.subjects.reorder'), [
            'school_class_id' => $class1->id,
            'orders' => [$hindi->id => 1, $english->id => 2],
        ])->assertRedirect();

        // Reorder for Class 2: English = 1, Hindi = 2
        $this->actingAs($admin)->post(route('admin.subjects.reorder'), [
            'school_class_id' => $class2->id,
            'orders' => [$english->id => 1, $hindi->id => 2],
        ])->assertRedirect();

        $c1Subjects = $class1->subjects()->whereIn('subjects.id', [$hindi->id, $english->id])->pluck('subjects.name')->all();
        $c2Subjects = $class2->subjects()->whereIn('subjects.id', [$hindi->id, $english->id])->pluck('subjects.name')->all();
        $this->assertSame(['SortTest Hindi', 'SortTest English'], $c1Subjects);
        $this->assertSame(['SortTest English', 'SortTest Hindi'], $c2Subjects);

        // Configure exams + published marks for both classes and verify public results headers follow class sort order
        $examType = ExamType::firstOrCreate(['code' => 'SORT_TEST_EX'], ['name' => 'Sort Test Exam', 'sort_order' => 60, 'status' => 'Active']);

        foreach ([$class1, $class2] as $idx => $cls) {
            $ex = Exam::create([
                'academic_session_id' => $session->id,
                'school_class_id' => $cls->id,
                'exam_type_id' => $examType->id,
                'name' => 'Sort Check Exam ' . ($idx + 1),
                'status' => 'Active',
            ]);
            // Deliberately create English ExamSubject BEFORE Hindi so DB id order != Class 1 order
            $esEng = ExamSubject::create(['exam_id' => $ex->id, 'subject_id' => $english->id, 'max_marks' => 100, 'pass_marks' => 33]);
            $esHin = ExamSubject::create(['exam_id' => $ex->id, 'subject_id' => $hindi->id, 'max_marks' => 100, 'pass_marks' => 33]);

            $stu = Admission::create([
                'admission_no' => 'SORT-STU-' . $cls->id,
                'name' => 'Sort Student ' . $cls->code,
                'class' => $cls->code,
                'academic_session_id' => $session->id,
                'status' => 'Approved',
            ]);
            StudentEnrollment::updateOrCreate(
                ['admission_id' => $stu->id, 'academic_session_id' => $session->id],
                ['school_class_id' => $cls->id, 'roll_no' => '1', 'status' => 'Active']
            );
            StudentMark::create([
                'exam_id' => $ex->id, 'exam_subject_id' => $esEng->id, 'academic_session_id' => $session->id,
                'school_class_id' => $cls->id, 'subject_id' => $english->id, 'admission_id' => $stu->id,
                'max_marks' => 100, 'obtained_marks' => 80, 'attendance_status' => 'Present', 'status' => 'Published',
            ]);
            StudentMark::create([
                'exam_id' => $ex->id, 'exam_subject_id' => $esHin->id, 'academic_session_id' => $session->id,
                'school_class_id' => $cls->id, 'subject_id' => $hindi->id, 'admission_id' => $stu->id,
                'max_marks' => 100, 'obtained_marks' => 90, 'attendance_status' => 'Present', 'status' => 'Published',
            ]);
        }

        $res1Html = $this->get(route('public.results.index', ['academic_session_id' => $session->id, 'school_class_id' => $class1->id]))
            ->assertOk()->getContent();
        $t1 = substr($res1Html, strpos($res1Html, 'Class Result Sheet'));
        $this->assertTrue(strpos($t1, 'SortTest Hindi') < strpos($t1, 'SortTest English'), 'Class 1 must display Hindi before English.');

        $res2Html = $this->get(route('public.results.index', ['academic_session_id' => $session->id, 'school_class_id' => $class2->id]))
            ->assertOk()->getContent();
        $t2 = substr($res2Html, strpos($res2Html, 'Class Result Sheet'));
        $this->assertTrue(strpos($t2, 'SortTest English') < strpos($t2, 'SortTest Hindi'), 'Class 2 must display English before Hindi.');
    }

    public function test_our_toppers_page_lists_all_classes_first_and_second_rankers_with_photos(): void
    {
        $session = AcademicSession::firstOrCreate(
            ['name' => '2026-27'],
            ['is_current' => true, 'status' => 'Active']
        );
        AcademicSession::where('id', '!=', $session->id)->update(['is_current' => false]);
        $session->update(['is_current' => true]);

        $nursery = SchoolClass::firstOrCreate(['code' => 'Nursery'], ['name' => 'Nursery', 'sort_order' => 1, 'is_active' => true]);
        $lkg = SchoolClass::firstOrCreate(['code' => 'LKG'], ['name' => 'LKG', 'sort_order' => 2, 'is_active' => true]);
        $ukg = SchoolClass::firstOrCreate(['code' => 'UKG'], ['name' => 'UKG', 'sort_order' => 3, 'is_active' => true]);
        $sub = Subject::firstOrCreate(['name' => 'TOPPER-TEST-SUB'], ['code' => 'TTS', 'status' => 'Active']);
        $examType = ExamType::firstOrCreate(['code' => 'TOPPER_PUB_EX'], ['name' => 'Topper Pub Exam', 'sort_order' => 70, 'status' => 'Active']);

        foreach ([$nursery, $lkg] as $cls) {
            $ex = Exam::create([
                'academic_session_id' => $session->id,
                'school_class_id' => $cls->id,
                'exam_type_id' => $examType->id,
                'name' => 'Topper Annual Test',
                'status' => 'Active',
            ]);
            $es = ExamSubject::create(['exam_id' => $ex->id, 'subject_id' => $sub->id, 'max_marks' => 100, 'pass_marks' => 33]);

            $students = [
                ['name' => $cls->code . ' First Topper',  'photo' => "uploads/photos/{$cls->code}_1.jpg", 'marks' => 97, 'status' => 'Published', 'roll' => '1'],
                ['name' => $cls->code . ' Second Topper', 'photo' => "uploads/photos/{$cls->code}_2.jpg", 'marks' => 91, 'status' => 'Published', 'roll' => '2'],
                ['name' => $cls->code . ' Third Student', 'photo' => "uploads/photos/{$cls->code}_3.jpg", 'marks' => 80, 'status' => 'Published', 'roll' => '3'],
                ['name' => $cls->code . ' Draft Topper',  'photo' => null,                                  'marks' => 99, 'status' => 'Draft',     'roll' => '4'],
            ];

            foreach ($students as $st) {
                $adm = Admission::create([
                    'admission_no' => 'TOP-' . $cls->code . '-' . $st['roll'],
                    'name' => $st['name'],
                    'class' => $cls->code,
                    'academic_session_id' => $session->id,
                    'student_photo' => $st['photo'],
                    'status' => 'Approved',
                ]);
                StudentEnrollment::updateOrCreate(
                    ['admission_id' => $adm->id, 'academic_session_id' => $session->id],
                    ['school_class_id' => $cls->id, 'roll_no' => $st['roll'], 'status' => 'Active']
                );
                StudentMark::create([
                    'exam_id' => $ex->id, 'exam_subject_id' => $es->id, 'academic_session_id' => $session->id,
                    'school_class_id' => $cls->id, 'subject_id' => $sub->id, 'admission_id' => $adm->id,
                    'max_marks' => 100, 'obtained_marks' => $st['marks'], 'attendance_status' => 'Present', 'status' => $st['status'],
                ]);
            }
        }

        $response = $this->get(route('public.toppers.index', ['exam_type_id' => $examType->id]));

        $response->assertOk()
            ->assertSee('Our School Toppers')
            ->assertSee('>SN<', false)
            ->assertSee('>Class<', false)
            ->assertSee('>1st Rank<', false)
            ->assertSee('>2nd Rank<', false)
            ->assertSee('>3rd Rank<', false)
            ->assertSee('Nursery First Topper')
            ->assertSee('Nursery Second Topper')
            ->assertSee('Nursery Third Student')
            ->assertSee('LKG First Topper')
            ->assertSee('LKG Second Topper')
            ->assertSee('LKG Third Student')
            ->assertSee('uploads/photos/Nursery_1.jpg')
            ->assertSee('uploads/photos/LKG_2.jpg')
            ->assertSee('uploads/photos/Nursery_3.jpg')
            ->assertSee('97.00%')
            ->assertSee('91.00%')
            ->assertSee('80.00%')
            ->assertDontSee('Nursery Draft Topper');

        // Ensure 3rd topper from LKG does not leak into subsequent classes with no published results (e.g. UKG)
        $this->assertSame(1, substr_count($response->getContent(), '>LKG Third Student<'));
    }
}
