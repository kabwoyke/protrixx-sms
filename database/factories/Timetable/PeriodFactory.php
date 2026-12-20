<?php

declare(strict_types=1);

namespace Database\Factories\Timetable;

use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Period>
 */
class PeriodFactory extends Factory
{
    protected $model = Period::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['term_id' => Term::factory(), 'name' => 'Period', 'starts_at' => '08:00', 'ends_at' => '08:40'];
    }
}
