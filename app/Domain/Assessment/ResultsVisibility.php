<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Platform\Models\SchoolMembership;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Who sees what of an exam: assessments:manage everything; a class teacher their own class in full;
 * a subject teacher only the subjects they teach, with no mean grade or overall position.
 *
 * @phpstan-import-type Results from ExamResults
 */
final class ResultsVisibility
{
    /**
     * @param  Results  $results
     * @return Results
     */
    public function narrow(array $results): array
    {
        if (Gate::allows(PermissionCatalogue::ASSESSMENTS_MANAGE)) {
            return $results;
        }

        $mine = Gate::allows(PermissionCatalogue::ASSESSMENTS_ENTER)
            ? SchoolMembership::query()->where('user_id', Auth::id())->where('status', 'active')->value('id')
            : null;
        $ownClasses = $mine === null ? [] : ClassGroup::query()->where('class_teacher_membership_id', $mine)->pluck('id')->all();
        $taught = [];
        foreach ($mine === null ? [] : SubjectAllocation::query()->where('teacher_membership_id', $mine)->get() as $allocation) {
            $taught[$allocation->class_group_id][$allocation->subject_id] = true;
        }

        $rows = [];
        $shown = [];
        foreach ($results['rows'] as $row) {
            if (in_array($row['class_id'], $ownClasses, true)) {
                $rows[] = $row;
                $shown[$row['class_id']] = $results['subjects'];

                continue;
            }

            $subjects = array_intersect_key($row['subjects'], $taught[$row['class_id']] ?? []);
            if ($subjects !== []) {
                $rows[] = ['subjects' => $subjects, 'overall' => null, 'class_position' => null, 'form_position' => null, 'deviation' => null] + $row;
                $shown[$row['class_id']] = ($shown[$row['class_id']] ?? []) + array_intersect_key($results['subjects'], $subjects);
            }
        }

        $subjectIds = array_merge([], ...array_map(array_keys(...), array_values($shown)));
        $means = [];
        foreach (array_intersect_key($results['means'], array_flip($subjectIds)) as $subjectId => $mean) {
            $classes = array_filter($mean['classes'], fn (string $classId): bool => isset($shown[$classId][$subjectId]), ARRAY_FILTER_USE_KEY);
            $means[$subjectId] = ['form' => $mean['form'], 'classes' => $classes];
        }

        return [
            'subjects' => array_intersect_key($results['subjects'], array_flip($subjectIds)),
            'classes' => array_intersect_key($results['classes'], $shown),
            'rows' => $rows,
            'means' => $means,
        ] + $results;
    }
}
