<?php

declare(strict_types=1);

namespace App\Domain\Classes\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Classes\Models\Stream;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Validation\ValidationException;

/**
 * Creates a class (a level and optional stream in one academic year) or changes its class
 * teacher. Every id is re-read through tenant-scoped queries, so another school's id is
 * "not found" rather than silently accepted.
 */
final class SaveClassGroup
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(string $academicYearId, string $levelId, ?string $streamId, ?string $classTeacherMembershipId, ?string $classGroupId = null): ClassGroup
    {
        $year = AcademicYear::query()->findOrFail($academicYearId);
        $level = Level::query()->findOrFail($levelId);
        $stream = $streamId === null || $streamId === '' ? null : Stream::query()->findOrFail($streamId);
        $teacher = $classTeacherMembershipId === null || $classTeacherMembershipId === '' ? null : SchoolMembership::query()->where('status', 'active')->findOrFail($classTeacherMembershipId);

        $duplicate = ClassGroup::query()
            ->where('academic_year_id', $year->id)->where('level_id', $level->id)
            ->where('stream_key', $stream->id ?? '')
            ->when($classGroupId !== null, fn ($q) => $q->whereKeyNot($classGroupId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['level_id' => __('ui.classes.errors.duplicate')]);
        }

        $class = $classGroupId === null ? new ClassGroup : ClassGroup::query()->findOrFail($classGroupId);
        $before = $class->exists ? $class->only(['academic_year_id', 'level_id', 'stream_id', 'class_teacher_membership_id']) : null;
        $class->fill(['academic_year_id' => $year->id, 'level_id' => $level->id, 'stream_id' => $stream?->id, 'class_teacher_membership_id' => $teacher?->id])->save();
        $this->audit->handle('class.saved', $class, $before, $class->only(['academic_year_id', 'level_id', 'stream_id', 'class_teacher_membership_id']));

        return $class;
    }
}
