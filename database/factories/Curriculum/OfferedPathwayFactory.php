<?php

declare(strict_types=1);

namespace Database\Factories\Curriculum;

use App\Domain\Curriculum\Models\OfferedPathway;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfferedPathway>
 */
class OfferedPathwayFactory extends Factory
{
    protected $model = OfferedPathway::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['pathway' => fake()->unique()->randomElement((array) config('kenya.pathways'))];
    }
}
