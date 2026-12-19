<?php

declare(strict_types=1);

namespace Database\Factories\Staff;

use App\Domain\Staff\Models\StaffContract;
use App\Domain\Staff\Models\StaffProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffContract>
 */
class StaffContractFactory extends Factory
{
    protected $model = StaffContract::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['staff_profile_id' => StaffProfile::factory(), 'starts_on' => '2030-01-01'];
    }
}
