<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Actions\AllocationHasAssessments;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Curriculum\Teachers;
use App\Domain\Timetable\Actions\SyncAllocationLessons;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sets what one class takes. A row with lessons adds or changes that subject; a row without
 * removes it. Subjects not mentioned are left alone.
 */
final class SaveClassAllocations
{
    public function __construct(private readonly Teachers $teachers, private readonly SyncAllocationLessons $lessons, private readonly AllocationHasAssessments $assessed) {}

    /**
     * @param  array<string, array<string, mixed>>  $rows  subject id => teacher, lessons, block
     *
     * @throws ValidationException
     */
    public function handle(ClassGroup $class, array $rows): void
    {
        Gate::authorize(PermissionCatalogue::ALLOCATIONS_MANAGE);
        $class->loadMissing('level');

        // Only subjects of this class's level group.
        $allowed = Subject::query()->where('band', $class->level->band)->pluck('id')->all();
        abort_unless(array_diff(array_keys($rows), $allowed) === [], 404);

        $data = Validator::make(['rows' => $rows], [
            'rows.*.lessons' => ['nullable', 'integer', 'min:0', 'max:60'],
            'rows.*.teacher' => ['nullable', Rule::in($this->teachers->query()->pluck('id')->all())],
            'rows.*.block' => ['nullable', 'string', 'max:40'],
        ])->validate();

        DB::transaction(function () use ($class, $rows, $data): void {
            $current = SubjectAllocation::query()->where('class_group_id', $class->id)->get()->keyBy('subject_id');

            foreach (array_keys($rows) as $subjectId) {
                $row = $data['rows'][$subjectId] ?? [];
                $lessons = (int) ($row['lessons'] ?? 0);
                $allocation = $current->get($subjectId);

                if ($lessons === 0) {
                    if ($allocation !== null && $this->assessed->handle($allocation->id)) {
                        throw ValidationException::withMessages(["rows.{$subjectId}.lessons" => __('ui.assessments.subject_in_use')]);
                    }
                    $allocation?->delete();

                    continue;
                }

                $allocation ??= new SubjectAllocation(['class_group_id' => $class->id, 'subject_id' => $subjectId]);
                $allocation->fill([
                    'lessons_per_week' => $lessons,
                    'teacher_membership_id' => ($row['teacher'] ?? '') ?: null,
                    'block' => trim((string) ($row['block'] ?? '')) ?: null,
                ])->save();
                if ($allocation->wasChanged(['teacher_membership_id', 'block'])) {
                    $this->lessons->handle($allocation);
                }
            }
        });
    }
}
