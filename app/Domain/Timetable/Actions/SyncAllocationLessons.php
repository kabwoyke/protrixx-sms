<?php

declare(strict_types=1);

namespace App\Domain\Timetable\Actions;

use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Timetable\Models\TimetableLesson;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Carries a new teacher or option block to the lessons already on the timetable, and refuses the
 * change if it would make a clash. Call it inside the transaction that changes the allocation.
 */
final class SyncAllocationLessons
{
    /**
     * @throws ValidationException
     */
    public function handle(SubjectAllocation $allocation): void
    {
        foreach (TimetableLesson::query()->where('allocation_id', $allocation->id)->get() as $lesson) {
            $others = TimetableLesson::query()->where('term_id', $lesson->term_id)->where('day', $lesson->day)->where('period_id', $lesson->period_id)
                ->where('class_group_id', $lesson->class_group_id)->whereKeyNot($lesson->id)->get();

            if ($others->contains(fn (TimetableLesson $o): bool => $allocation->block === null || $o->block !== $allocation->block)) {
                $this->refuse($allocation, 'block', __('ui.timetable.errors.block_in_use'));
            }

            try {
                $lesson->fill(['teacher_membership_id' => $allocation->teacher_membership_id, 'block' => $allocation->block])->save();
            } catch (UniqueConstraintViolationException) {
                $this->refuse($allocation, 'teacher', __('ui.timetable.errors.teacher_busy'));
            }
        }
    }

    private function refuse(SubjectAllocation $allocation, string $field, string $message): never
    {
        throw ValidationException::withMessages(["rows.{$allocation->subject_id}.{$field}" => $message]);
    }
}
