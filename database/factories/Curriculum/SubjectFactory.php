<?php

declare(strict_types=1);

namespace Database\Factories\Curriculum;

use App\Domain\Curriculum\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['curriculum' => 'cbc', 'band' => 'junior', 'name' => 'Subject '.fake()->unique()->numberBetween(1, 100000)];
    }
}
