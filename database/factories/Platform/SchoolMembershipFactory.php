<?php

declare(strict_types=1);

namespace Database\Factories\Platform;

use App\Domain\Platform\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Create inside Tenancy::run(): tenant_id is filled from the current tenant.
 *
 * @extends Factory<SchoolMembership>
 */
class SchoolMembershipFactory extends Factory
{
    protected $model = SchoolMembership::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'status' => 'active'];
    }
}
