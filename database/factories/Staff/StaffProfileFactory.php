<?php

declare(strict_types=1);

namespace Database\Factories\Staff;

use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Staff\Models\StaffProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffProfile>
 */
class StaffProfileFactory extends Factory
{
    protected $model = StaffProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['school_membership_id' => SchoolMembership::factory(), 'employment_type' => 'bom'];
    }
}
