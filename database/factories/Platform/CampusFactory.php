<?php

declare(strict_types=1);

namespace Database\Factories\Platform;

use App\Domain\Platform\Models\Campus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Create inside Tenancy::run(): tenant_id is filled from the current tenant.
 *
 * @extends Factory<Campus>
 */
class CampusFactory extends Factory
{
    protected $model = Campus::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->unique()->city().' Campus', 'is_main' => false];
    }
}
