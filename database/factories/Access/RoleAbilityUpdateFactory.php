<?php

declare(strict_types=1);

namespace Database\Factories\Access;

use App\Domain\Access\Models\RoleAbilityUpdate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoleAbilityUpdate>
 */
class RoleAbilityUpdateFactory extends Factory
{
    protected $model = RoleAbilityUpdate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['batch' => 'test-'.fake()->unique()->numberBetween(1, 100000)];
    }
}
