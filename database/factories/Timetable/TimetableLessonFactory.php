<?php

declare(strict_types=1);

namespace Database\Factories\Timetable;

use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\Period;
use App\Domain\Timetable\Models\TimetableLesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimetableLesson>
 */
class TimetableLessonFactory extends Factory
{
    protected $model = TimetableLesson::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'term_id' => Term::factory(), 'day' => 1, 'period_id' => Period::factory(), 'allocation_id' => SubjectAllocation::factory(),
            'class_group_id' => fn (array $a): string => (string) SubjectAllocation::query()->whereKey($a['allocation_id'])->value('class_group_id'),
        ];
    }
}
