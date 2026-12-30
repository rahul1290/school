<?php

namespace Database\Seeders;

use App\Models\GalleryAlbum;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    /**
     * Seed default Gallery Albums matching the website design.
     *
     * @return void
     */
    public function run()
    {
        $fallbackImg1 = file_exists(public_path('images/sections/1780214465_100262875.jpeg'))
            ? 'images/sections/1780214465_100262875.jpeg'
            : (file_exists(public_path('images/slider1.png')) ? 'images/slider1.png' : null);

        $fallbackImg2 = file_exists(public_path('images/sections/1780214483_1002628765.jpg'))
            ? 'images/sections/1780214483_1002628765.jpg'
            : $fallbackImg1;

        $albums = [
            [
                'slug' => 'school-activities',
                'title' => 'School Activities',
                'icon' => '🏫',
                'description' => 'Classroom learning, morning assemblies, science fairs, and student activities.',
                'cover_image_path' => $fallbackImg1,
                'display_order' => 1,
                'is_active' => true,
            ],
            [
                'slug' => 'cultural-programmes',
                'title' => 'Cultural Programmes',
                'icon' => '🎭',
                'description' => 'Annual function dances, music performances, drama, and cultural events.',
                'cover_image_path' => $fallbackImg2,
                'display_order' => 2,
                'is_active' => true,
            ],
            [
                'slug' => 'sports-events',
                'title' => 'Sports Events',
                'icon' => '🏃',
                'description' => 'Annual sports meet, athletics, kabaddi, kho-kho, and yoga sessions.',
                'cover_image_path' => $fallbackImg1,
                'display_order' => 3,
                'is_active' => true,
            ],
            [
                'slug' => 'educational-tours',
                'title' => 'Educational Tours',
                'icon' => '🚌',
                'description' => 'Field trips, museum visits, and experiential outdoor excursions.',
                'cover_image_path' => $fallbackImg2,
                'display_order' => 4,
                'is_active' => true,
            ],
            [
                'slug' => 'celebrations',
                'title' => 'Celebrations',
                'icon' => '🪔',
                'description' => 'Independence Day, Republic Day, Guru Purnima, and festival celebrations.',
                'cover_image_path' => $fallbackImg1,
                'display_order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($albums as $album) {
            GalleryAlbum::firstOrCreate(
                ['slug' => $album['slug']],
                $album
            );
        }
    }
}
