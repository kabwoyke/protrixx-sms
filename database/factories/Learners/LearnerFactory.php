<?php

declare(strict_types=1);

namespace Database\Factories\Learners;

use App\Domain\Learners\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fake Kenyan-style names only (never real learner data).
 *
 * @extends Factory<Learner>
 */
class LearnerFactory extends Factory
{
    protected $model = Learner::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'admission_no' => (string) fake()->unique()->numberBetween(10000, 99999999),
            'first_name' => fake()->randomElement(['Amani', 'Baraka', 'Wanjiru', 'Achieng', 'Kiprono', 'Zawadi', 'Otieno', 'Neema', 'Mwangi', 'Halima']),
            'middle_name' => null,
            'last_name' => fake()->randomElement(['Kamau', 'Odhiambo', 'Chebet', 'Mutua', 'Wafula', 'Njeri', 'Omondi', 'Barasa', 'Kiptoo', 'Mwende']),
            'gender' => fake()->randomElement(['female', 'male']),
            'date_of_birth' => fake()->dateTimeBetween('-17 years', '-5 years')->format('Y-m-d'),
            'status' => 'active',
        ];
    }
}
