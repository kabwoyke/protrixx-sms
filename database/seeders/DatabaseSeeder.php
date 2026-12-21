<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Only demo data exists, and only for local use.
     */
    public function run(): void
    {
        $this->call([DemoSchoolsSeeder::class, DemoAcademicsSeeder::class, DemoAssessmentsSeeder::class, DemoExamsSeeder::class, DemoReportsSeeder::class]);
    }
}
