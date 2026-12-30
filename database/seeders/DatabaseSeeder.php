<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            AdminUserSeeder::class,
            HomepageSeeder::class,
            PageSeeder::class,
            AcademicExamSeeder::class,
            AcademicsSeeder::class,
            FacilitiesSeeder::class,
            GallerySeeder::class,
            VacancySeeder::class,
        ]);
    }
}
