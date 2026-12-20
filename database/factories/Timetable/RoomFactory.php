<?php

declare(strict_types=1);

namespace Database\Factories\Timetable;

use App\Domain\Timetable\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => 'Room '.fake()->unique()->numberBetween(1, 100000)];
    }
}
