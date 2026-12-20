<?php

declare(strict_types=1);

namespace App\Domain\Timetable\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\Period;
use App\Domain\Timetable\Models\Room;
use App\Domain\Timetable\Models\TimetableLesson;
use App\Domain\Timetable\TimetableDays;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Puts a lesson in a slot, or moves one there. Nothing is written if the class, the teacher or
 * the room is already busy, or if every lesson of the week is placed. Lessons of one option block
 * may share a class's slot.
 */
final class PlaceLesson
{
    public function __construct(private readonly TimetableDays $days) {}

    /**
     * @throws ValidationException
     */
    public function handle(Term $term, SubjectAllocation $allocation, int $day, Period $period, ?Room $room = null, ?TimetableLesson $moving = null): TimetableLesson
    {
        Gate::authorize(PermissionCatalogue::TIMETABLE_MANAGE);
        $class = ClassGroup::query()->findOrFail($allocation->class_group_id);
        abort_unless($class->academic_year_id === $term->academic_year_id && $period->term_id === $term->id && in_array($day, $this->days->all(), true), 404);
        abort_if($moving !== null && ($moving->term_id !== $term->id || $moving->allocation_id !== $allocation->id), 404);

        if ($period->is_break) {
            $this->refuse('break');
        }
        if ($room !== null && ! $room->is_active && $room->id !== $moving?->room_id) {
            $this->refuse('room_off');
        }

        try {
            return DB::transaction(function () use ($term, $allocation, $class, $day, $period, $room, $moving): TimetableLesson {
                // One editor at a time per class, so the option block check holds.
                ClassGroup::query()->whereKey($class->id)->lockForUpdate()->firstOrFail();

                $slot = fn (): Builder => TimetableLesson::query()->where('term_id', $term->id)->where('day', $day)->where('period_id', $period->id)
                    ->when($moving !== null, fn ($q) => $q->whereKeyNot($moving?->id));

                foreach ($slot()->where('class_group_id', $class->id)->get() as $other) {
                    if ($allocation->block === null || $other->block !== $allocation->block || $other->allocation_id === $allocation->id) {
                        $this->refuse('class_clash');
                    }
                }

                $teacher = $allocation->teacher_membership_id;
                $busy = $teacher === null ? null : $slot()->where('teacher_membership_id', $teacher)->with(['classGroup.level', 'classGroup.stream'])->first();
                if ($busy !== null) {
                    $this->refuse('teacher_clash', ['class' => $busy->classGroup->displayName()]);
                }

                $taken = $room === null ? null : $slot()->where('room_id', $room->id)->with(['classGroup.level', 'classGroup.stream'])->first();
                if ($taken !== null) {
                    $this->refuse('room_clash', ['class' => $taken->classGroup->displayName()]);
                }

                if ($moving === null && TimetableLesson::query()->where('term_id', $term->id)->where('allocation_id', $allocation->id)->count() >= $allocation->lessons_per_week) {
                    $this->refuse('all_placed');
                }

                $lesson = $moving ?? new TimetableLesson;
                $lesson->fill([
                    'term_id' => $term->id, 'day' => $day, 'period_id' => $period->id, 'allocation_id' => $allocation->id,
                    'class_group_id' => $class->id, 'teacher_membership_id' => $teacher, 'room_id' => $room?->id, 'block' => $allocation->block,
                ])->save();

                return $lesson;
            });
        } catch (UniqueConstraintViolationException) {
            // Someone else placed a lesson between the check and the write.
            $this->refuse('taken');
        }
    }

    public function remove(TimetableLesson $lesson): void
    {
        Gate::authorize(PermissionCatalogue::TIMETABLE_MANAGE);

        $lesson->delete();
    }

    /**
     * @param  array<string, string>  $replace
     *
     * @throws ValidationException
     */
    private function refuse(string $reason, array $replace = []): never
    {
        throw ValidationException::withMessages(['timetable' => __('ui.timetable.errors.'.$reason, $replace)]);
    }
}
