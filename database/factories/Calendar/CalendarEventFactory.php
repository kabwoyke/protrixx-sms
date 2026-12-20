<?php

declare(strict_types=1);

namespace Database\Factories\Calendar;

use App\Domain\Calendar\EventKind;
use App\Domain\Calendar\Models\CalendarEvent;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarEvent>
 */
class CalendarEventFactory extends Factory
{
    protected $model = CalendarEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(), 'kind' => EventKind::Event,
            'title' => 'Event '.fake()->unique()->numberBetween(1, 100000), 'starts_on' => '2031-02-03', 'ends_on' => '2031-02-03',
        ];
    }
}
