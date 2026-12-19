<?php

declare(strict_types=1);

namespace Database\Factories\Classes;

use App\Domain\Classes\Models\Stream;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stream>
 */
class StreamFactory extends Factory
{
    protected $model = Stream::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->unique()->randomElement(['East', 'West', 'North', 'South', 'Blue', 'Green', 'Red', 'Gold']).' '.fake()->unique()->numberBetween(1, 9999)];
    }
}
