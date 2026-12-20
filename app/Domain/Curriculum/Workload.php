<?php

declare(strict_types=1);

namespace App\Domain\Curriculum;

use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Platform\Models\SchoolMembership;
use Illuminate\Support\Collection;

/** What each teacher carries in one academic year. */
final class Workload
{
    public function __construct(private readonly Teachers $teachers) {}

    /**
     * Every teacher, including those with nothing yet, and anyone still holding lessons who can no
     * longer teach, busiest first.
     *
     * @return Collection<int, array{name: string, lessons: int, available: bool, allocations: Collection<int, SubjectAllocation>}>
     */
    public function for(string $academicYearId): Collection
    {
        $allocations = SubjectAllocation::query()->with(['subject', 'classGroup.level', 'classGroup.stream'])
            ->whereNotNull('teacher_membership_id')
            ->whereHas('classGroup', fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->get()->groupBy('teacher_membership_id');

        $available = $this->teachers->query()->pluck('id')->all();
        $ids = array_unique([...$available, ...$allocations->keys()->all()]);

        return SchoolMembership::query()->with('user')->whereKey($ids)->get()
            ->map(function (SchoolMembership $teacher) use ($allocations, $available): array {
                /** @var Collection<int, SubjectAllocation> $mine */
                $mine = $allocations->get($teacher->id, collect())->sortBy(fn (SubjectAllocation $a): string => $a->classGroup->displayName().' '.$a->subject->name)->values();

                return [
                    'name' => (string) ($teacher->user->name ?? ''),
                    'lessons' => (int) $mine->sum('lessons_per_week'),
                    'available' => in_array($teacher->id, $available, true),
                    'allocations' => $mine,
                ];
            })
            ->sortBy([['lessons', 'desc'], ['name', 'asc']])->values();
    }
}
