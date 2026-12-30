<?php

namespace Database\Seeders;

use App\Models\Vacancy;
use Illuminate\Database\Seeder;

class VacancySeeder extends Seeder
{
    /**
     * Seed sample active vacancies for the Contact & Careers page.
     *
     * @return void
     */
    public function run()
    {
        $items = [
            [
                'title' => 'Primary Teacher (PRT) — Mathematics & Science',
                'department' => 'Primary School (Class 1–5)',
                'employment_type' => 'Full Time',
                'qualification' => 'Graduate with D.El.Ed. / B.Ed.',
                'experience' => '1–3 Years (Freshers Welcome)',
                'positions_count' => 2,
                'description' => 'Seeking dedicated primary school teachers with strong conceptual clarity and interactive classroom teaching skills.',
                'display_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Middle School Teacher (TGT) — English & Social Science',
                'department' => 'Middle School (Class 6–8)',
                'employment_type' => 'Full Time',
                'qualification' => 'B.A. / M.A. with B.Ed.',
                'experience' => '2+ Years Preferred',
                'positions_count' => 1,
                'description' => 'Responsible for CGBSE middle school English and Social Science classes, student assessments, and holistic mentoring.',
                'display_order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'Pre-Primary / Nursery Teacher (NTT)',
                'department' => 'Pre-Primary (Nursery – UKG)',
                'employment_type' => 'Full Time',
                'qualification' => 'Graduate / NTT / Montessori Trained',
                'experience' => '1+ Year',
                'positions_count' => 2,
                'description' => 'Caring and energetic educators for activity-based foundational learning in Nursery, LKG, and UKG.',
                'display_order' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($items as $item) {
            Vacancy::firstOrCreate(
                ['title' => $item['title']],
                $item
            );
        }
    }
}
