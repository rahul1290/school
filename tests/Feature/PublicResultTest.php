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

        // Homepage also shows the Results tab in public navigation
        $this->get('/')->assertOk()->assertSee(route('public.results.index'));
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
        $this->assertStringContainsString('>Marksheet<', $tableHtml);

        $vikram = Admission::where('admission_no', 'PUB-010')->firstOrFail();
        $draftStudent = Admission::where('admission_no', 'PUB-005')->firstOrFail();

        $this->assertStringContainsString(route('public.results.marksheet', ['admission' => $vikram->id, 'exam' => $exam->id]), $tableHtml);
        $this->assertStringContainsString(route('public.results.studentDownload', ['admission' => $vikram->id, 'exam' => $exam->id]), $tableHtml);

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
}
