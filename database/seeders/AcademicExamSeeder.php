<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\ExamType;
use App\Models\GradingRule;
use App\Models\SchoolClass;
use App\Services\EnrollmentService;
use Illuminate\Database\Seeder;

class AcademicExamSeeder extends Seeder
{
    /**
     * Seed default academic session, school classes, exam types, grading rules, and enrollments.
     *
     * @return void
     */
    public function run()
    {
        $session = AcademicSession::firstOrCreate(
            ['name' => '2026-27'],
            [
                'start_date' => '2026-04-01',
                'end_date' => '2027-03-31',
                'is_current' => true,
                'is_active' => true,
            ]
        );

        if (! AcademicSession::where('is_current', true)->exists()) {
            $session->update(['is_current' => true]);
        }

        $classes = [
            ['name' => 'Nursery', 'code' => 'Nursery', 'sort_order' => 1],
            ['name' => 'LKG', 'code' => 'LKG', 'sort_order' => 2],
            ['name' => 'UKG', 'code' => 'UKG', 'sort_order' => 3],
        ];

        for ($i = 1; $i <= 12; $i++) {
            $suffix = match ($i) {
                1 => 'st',
                2 => 'nd',
                3 => 'rd',
                default => 'th',
            };
            $classes[] = [
                'name' => "Class {$i} ({$i}{$suffix})",
                'code' => (string) $i,
                'sort_order' => 3 + $i,
            ];
        }

        foreach ($classes as $cls) {
            SchoolClass::updateOrCreate(
                ['code' => $cls['code']],
                [
                    'name' => $cls['name'],
                    'sort_order' => $cls['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        $examTypes = [
            [
                'name' => 'Quarterly Examination',
                'code' => 'QUARTERLY',
                'description' => 'First-term quarterly assessment.',
                'allow_multiple' => false,
                'is_default' => true,
                'status' => 'Active',
                'sort_order' => 1,
            ],
            [
                'name' => 'Half-Yearly Examination',
                'code' => 'HALF_YEARLY',
                'description' => 'Mid-session half-yearly assessment.',
                'allow_multiple' => false,
                'is_default' => true,
                'status' => 'Active',
                'sort_order' => 2,
            ],
            [
                'name' => 'Annual Examination',
                'code' => 'ANNUAL',
                'description' => 'Final year-end annual assessment.',
                'allow_multiple' => false,
                'is_default' => true,
                'status' => 'Active',
                'sort_order' => 3,
            ],
        ];

        foreach ($examTypes as $type) {
            ExamType::firstOrCreate(['name' => $type['name']], $type);
        }

        $gradingRules = [
            ['grade' => 'A+', 'min_percentage' => 90.00, 'max_percentage' => 100.00, 'grade_point' => 10.00, 'description' => 'Outstanding', 'is_passing' => true, 'sort_order' => 1],
            ['grade' => 'A',  'min_percentage' => 80.00, 'max_percentage' => 89.99,  'grade_point' => 9.00,  'description' => 'Excellent', 'is_passing' => true, 'sort_order' => 2],
            ['grade' => 'B+', 'min_percentage' => 70.00, 'max_percentage' => 79.99,  'grade_point' => 8.00,  'description' => 'Very Good', 'is_passing' => true, 'sort_order' => 3],
            ['grade' => 'B',  'min_percentage' => 60.00, 'max_percentage' => 69.99,  'grade_point' => 7.00,  'description' => 'Good', 'is_passing' => true, 'sort_order' => 4],
            ['grade' => 'C',  'min_percentage' => 50.00, 'max_percentage' => 59.99,  'grade_point' => 6.00,  'description' => 'Average', 'is_passing' => true, 'sort_order' => 5],
            ['grade' => 'D',  'min_percentage' => 33.00, 'max_percentage' => 49.99,  'grade_point' => 4.00,  'description' => 'Pass', 'is_passing' => true, 'sort_order' => 6],
            ['grade' => 'F',  'min_percentage' => 0.00,  'max_percentage' => 32.99,  'grade_point' => 0.00,  'description' => 'Needs Improvement', 'is_passing' => false, 'sort_order' => 7],
        ];

        if (GradingRule::count() === 0) {
            foreach ($gradingRules as $rule) {
                GradingRule::create(array_merge($rule, ['is_active' => true]));
            }
        }

        app(EnrollmentService::class)->syncAllApprovedForSession($session);
    }
}
