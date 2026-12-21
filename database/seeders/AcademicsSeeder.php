<?php

namespace Database\Seeders;

use App\Models\AcademicAccordion;
use App\Models\AcademicSlide;
use Illuminate\Database\Seeder;

class AcademicsSeeder extends Seeder
{
    /**
     * Seed default Academic Carousel slides and the eight Academic Accordions.
     *
     * @return void
     */
    public function run()
    {
        if (AcademicSlide::count() === 0) {
            $defaultImg1 = file_exists(public_path('images/sections/1780214465_100262875.jpeg'))
                ? 'images/sections/1780214465_100262875.jpeg'
                : (file_exists(public_path('images/slider1.png')) ? 'images/slider1.png' : 'images/logo.png');

            $defaultImg2 = file_exists(public_path('images/sections/1780214483_1002628765.jpg'))
                ? 'images/sections/1780214483_1002628765.jpg'
                : $defaultImg1;

            AcademicSlide::create([
                'title' => 'Academic Excellence Rooted in Values',
                'description' => 'CGBSE curriculum from Nursery to Class 8 focused on conceptual clarity, holistic development, and lifelong learning.',
                'image_path' => $defaultImg1,
                'button_text' => 'Apply for Admission',
                'button_url' => '/admission',
                'display_order' => 1,
                'is_active' => true,
            ]);

            AcademicSlide::create([
                'title' => 'Concept-Based & Smart Class Learning',
                'description' => 'Engaging activity-based lessons, practical learning, and personal attention for every learner.',
                'image_path' => $defaultImg2,
                'button_text' => 'View Exam Results',
                'button_url' => '/results',
                'display_order' => 2,
                'is_active' => true,
            ]);
        }

        $accordions = [
            [
                'slug' => 'board-and-syllabus',
                'title' => 'Board and Syllabus',
                'description' => '<p>Gyanoday Vidya Niketan follows the curriculum prescribed by the <strong>Chhattisgarh Board of Secondary Education (CGBSE)</strong>.</p><p>Our academic programme focuses on conceptual understanding, subject knowledge and the overall development of students.</p>',
                'bullet_title' => null,
                'bullet_points' => [],
                'is_calendar_section' => false,
                'display_order' => 1,
                'is_active' => true,
            ],
            [
                'slug' => 'classes',
                'title' => 'Classes',
                'description' => '<p>Gyanoday Vidya Niketan provides quality education from Nursery to Class 8, focusing on the intellectual, physical, moral and spiritual development of every student.</p>',
                'bullet_title' => 'Classes Offered:',
                'bullet_points' => [
                    'Pre-Primary: Nursery, LKG & UKG',
                    'Primary: Class 1 to 5',
                    'Middle School: Class 6 to 8',
                ],
                'is_calendar_section' => false,
                'display_order' => 2,
                'is_active' => true,
            ],
            [
                'slug' => 'syllabus',
                'title' => 'Syllabus',
                'description' => '<p>Our curriculum is designed to develop strong academic foundations, practical knowledge, creativity and good values.</p>',
                'bullet_title' => 'Subjects Offered:',
                'bullet_points' => [
                    'Sanskrit',
                    'Hindi',
                    'English',
                    'Mathematics',
                    'Environmental Studies (EVS)',
                    'Science',
                    'Social Science',
                    'Computer',
                    'General Knowledge',
                    'Moral & Value Education',
                ],
                'is_calendar_section' => false,
                'display_order' => 3,
                'is_active' => true,
            ],
            [
                'slug' => 'teaching-method',
                'title' => 'Teaching Method',
                'description' => '<p>We follow a student-centred teaching approach that combines traditional values with modern educational methods.</p>',
                'bullet_title' => 'Teaching Methods:',
                'bullet_points' => [
                    'Activity-Based Learning',
                    'Concept-Based Teaching',
                    'Smart Class Learning',
                    'Practical Learning',
                    'Individual Attention',
                    'Moral and Spiritual Education',
                    'Sports and Physical Activities',
                ],
                'is_calendar_section' => false,
                'display_order' => 4,
                'is_active' => true,
            ],
            [
                'slug' => 'online-classes',
                'title' => 'Online Classes',
                'description' => '<p>To support students\' learning during summer vacations, the school conducts <strong>Online Classes during the Summer Vacation</strong>.</p><p>These classes help students remain connected with their studies and continue their learning from home.</p>',
                'bullet_title' => null,
                'bullet_points' => [],
                'is_calendar_section' => false,
                'display_order' => 5,
                'is_active' => true,
            ],
            [
                'slug' => 'examination-and-assessment',
                'title' => 'Examination and Assessment',
                'description' => '<p>The school follows a systematic examination and assessment system to evaluate students\' academic progress and learning outcomes.</p><p>Regular classwork, homework, notebook checking and teachers\' observations also help monitor students\' progress.</p>',
                'bullet_title' => 'Examination Schedule:',
                'bullet_points' => [
                    'Quarterly Examination - First Term Assessment',
                    'Half-Yearly Examination - Mid-Term Assessment',
                    'Annual Examination - Final Assessment',
                ],
                'is_calendar_section' => false,
                'display_order' => 6,
                'is_active' => true,
            ],
            [
                'slug' => 'common-educational-objective',
                'title' => 'Common Educational Objective',
                'description' => '<p>Our educational philosophy aims to nurture confident, compassionate, and knowledgeable learners grounded in ethical values.</p>',
                'bullet_title' => 'Key Educational Objectives:',
                'bullet_points' => [
                    'Build strong foundational literacy, numeracy, and analytical thinking skills.',
                    'Encourage curiosity, creativity, and joyful lifelong learning.',
                    'Instill moral integrity, discipline, respect, and civic responsibility.',
                ],
                'is_calendar_section' => false,
                'display_order' => 7,
                'is_active' => true,
            ],
            [
                'slug' => 'academic-calendar',
                'title' => 'Academic Calendar',
                'description' => '<p>Explore the school\'s academic year schedules, term dates, holidays, and examination timelines.</p>',
                'bullet_title' => null,
                'bullet_points' => [],
                'is_calendar_section' => true,
                'display_order' => 8,
                'is_active' => true,
            ],
        ];

        foreach ($accordions as $item) {
            AcademicAccordion::firstOrCreate(
                ['slug' => $item['slug']],
                $item
            );
        }
    }
}
