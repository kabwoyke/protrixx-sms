<?php

declare(strict_types=1);

namespace Database\Factories\Staff;

use App\Domain\Staff\Models\StaffProfile;
use App\Domain\Staff\Models\StaffQualification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffQualification>
 */
class StaffQualificationFactory extends Factory
{
    protected $model = StaffQualification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['staff_profile_id' => StaffProfile::factory(), 'title' => 'B.Ed', 'year_obtained' => 2015];
    }
}
