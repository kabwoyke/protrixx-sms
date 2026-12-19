<?php

declare(strict_types=1);

namespace Database\Factories\Classes;

use App\Domain\Classes\Models\Level;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Level>
 */
class LevelFactory extends Factory
{
    protected $model = Level::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 9000);

        return ['code' => "grade_{$n}", 'name' => "Grade {$n}", 'band' => 'upper_primary', 'position' => $n];
    }
}
