<?php

declare(strict_types=1);

namespace Database\Factories\Learners;

use App\Domain\Learners\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
{
    protected $model = Guardian::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Mary', 'John', 'Esther', 'Peter', 'Faith']).' '.fake()->randomElement(['Kamau', 'Odhiambo', 'Chebet', 'Mutua']),
            'phone' => sprintf('+2547000%05d', fake()->unique()->numberBetween(0, 99999)),
            'email' => null,
            'preferred_language' => 'en',
        ];
    }
}
