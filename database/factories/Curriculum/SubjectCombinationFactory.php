<?php

declare(strict_types=1);

namespace Database\Factories\Curriculum;

use App\Domain\Curriculum\Models\SubjectCombination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubjectCombination>
 */
class SubjectCombinationFactory extends Factory
{
    protected $model = SubjectCombination::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['pathway' => 'stem', 'name' => 'Combination '.fake()->unique()->numberBetween(1, 100000)];
    }
}
