<?php

namespace Database\Seeders;

use App\Models\FacilityAccordion;
use Illuminate\Database\Seeder;

class FacilitiesSeeder extends Seeder
{
    /**
     * Seed default Our Facilities accordion sections.
     *
     * @return void
     */
    public function run()
    {
        $items = [
            [
                'slug' => 'smart-classrooms',
                'title' => 'Smart Classrooms',
                'description' => '<p>Gyanoday Vidya Niketan provides spacious, well-ventilated classrooms equipped with modern audio-visual teaching aids to make everyday lessons interactive and engaging.</p>',
                'bullet_title' => 'Classroom Highlights:',
                'bullet_points' => [
                    'Audio-Visual Smart Learning Tools',
                    'Spacious & Well-Ventilated Rooms',
                    'Ergonomic Student Seating',
                    'Concept-Focused Visual Aids & Charts',
                ],
                'display_order' => 1,
                'is_active' => true,
            ],
            [
                'slug' => 'computer-and-science-laboratories',
                'title' => 'Computer & Science Laboratories',
                'description' => '<p>Hands-on experimentation and digital literacy are integral to our curriculum. Our dedicated labs allow students to apply classroom concepts through practical observation and guided computer sessions.</p>',
                'bullet_title' => 'Laboratory Facilities:',
                'bullet_points' => [
                    'Well-Equipped Computer Lab with Individual Systems',
                    'Science Experiment Kits & Models',
                    'Supervised Practical Learning Sessions',
                    'Foundation Coding & Digital Literacy Training',
                ],
                'display_order' => 2,
                'is_active' => true,
            ],
            [
                'slug' => 'library-and-reading-room',
                'title' => 'Library & Reading Room',
                'description' => '<p>Our school library fosters reading habits, curiosity, and independent study with age-appropriate books across subjects and languages.</p>',
                'bullet_title' => 'Library Resources:',
                'bullet_points' => [
                    'CGBSE Reference & Academic Books',
                    'Hindi, English & Sanskrit Literature',
                    'General Knowledge & Moral Story Collections',
                    'Quiet & Disciplined Reading Environment',
                ],
                'display_order' => 3,
                'is_active' => true,
            ],
            [
                'slug' => 'sports-and-playground',
                'title' => 'Sports & Playground',
                'description' => '<p>Physical fitness, teamwork, and sportsmanship are nurtured alongside academics through structured games and outdoor sports activities.</p>',
                'bullet_title' => 'Sports Amenities:',
                'bullet_points' => [
                    'Spacious School Playground',
                    'Track Events, Kho-Kho, Kabaddi & Athletics',
                    'Indoor Games for Cognitive Development',
                    'Regular PT, Yoga & Annual Sports Meet',
                ],
                'display_order' => 4,
                'is_active' => true,
            ],
            [
                'slug' => 'safe-campus-and-hygiene',
                'title' => 'Safe Campus, Drinking Water & Health Care',
                'description' => '<p>Student safety, cleanliness, and well-being remain our highest priorities across every part of the school campus.</p>',
                'bullet_title' => 'Campus Safety & Welfare:',
                'bullet_points' => [
                    'CCTV Monitored Campus Premises',
                    'Pure RO Drinking Water Stations',
                    'Clean & Hygienic Washrooms',
                    'First-Aid & Basic Medical Care Support',
                ],
                'display_order' => 5,
                'is_active' => true,
            ],
            [
                'slug' => 'school-transport',
                'title' => 'Transport Facility',
                'description' => '<p>Safe and punctual school transport connects students from surrounding villages and nearby areas around Deorbija with responsible drivers and attendants.</p>',
                'bullet_title' => 'Transport Features:',
                'bullet_points' => [
                    'Scheduled Route Coverage for Nearby Villages',
                    'Trained Drivers & Student Supervision',
                    'Timely Pickup and Drop-off Service',
                    'Regular Vehicle Safety & Maintenance Checks',
                ],
                'display_order' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($items as $item) {
            FacilityAccordion::firstOrCreate(
                ['slug' => $item['slug']],
                $item
            );
        }
    }
}
