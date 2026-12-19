<?php

declare(strict_types=1);

namespace Database\Factories\Admissions;

use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Classes\Models\Level;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdmissionApplication>
 */
class AdmissionApplicationFactory extends Factory
{
    protected $model = AdmissionApplication::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(), 'level_id' => Level::factory(), 'first_name' => 'Neema', 'last_name' => 'Wanjiru',
            'gender' => 'female', 'date_of_birth' => '2020-02-11', 'guardian_name' => 'Grace Wanjiru', 'guardian_phone' => '+254700000123',
            'relationship' => 'mother', 'applied_on' => '2026-11-02',
        ];
    }
}
