<?php

declare(strict_types=1);

namespace App\Domain\Timetable;

use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\Period;
use App\Domain\Timetable\Models\TimetableLesson;
use Illuminate\Support\Collection;

/** One term's timetable for a class, a teacher or a room, arranged for a grid. */
final class TimetableView
{
    public function __construct(private readonly TimetableDays $days) {}

    /**
     * @param  'class_group_id'|'teacher_membership_id'|'room_id'  $column
     * @return array{days: list<int>, periods: \Illuminate\Database\Eloquent\Collection<int, Period>, lessons: Collection<string, \Illuminate\Database\Eloquent\Collection<int, TimetableLesson>>}
     */
    public function for(Term $term, string $column, string $id): array
    {
        $lessons = TimetableLesson::query()
            ->with(['allocation.subject', 'classGroup.level', 'classGroup.stream', 'room', 'teacher.user'])
            ->where('term_id', $term->id)->where($column, $id)->get();

        return [
            'days' => $this->days->all(),
            'periods' => Period::query()->where('term_id', $term->id)->orderBy('starts_at')->get(),
            'lessons' => $lessons->groupBy(fn (TimetableLesson $l): string => $l->day.':'.$l->period_id)->toBase(),
        ];
    }
}
