<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\AssessmentType;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\SubjectAllocation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Makes the mark sheets an exam is still missing: one per paper for every class of the form that
 * is allocated the subject. Running it again only adds what is new, for example after a subject is
 * allocated to another class.
 */
final class GenerateExamAssessments
{
    /**
     * @return int how many were made
     *
     * @throws ValidationException
     */
    public function handle(Exam $exam): int
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        $exam = Exam::query()->with(['term', 'subjects'])->whereKey($exam->id)->firstOrFail();
        $classes = ClassGroup::query()->where('level_id', $exam->level_id)->where('academic_year_id', $exam->term->academic_year_id)->pluck('id');
        $made = 0;

        foreach ($exam->subjects as $subject) {
            foreach (SubjectAllocation::query()->whereIn('class_group_id', $classes)->where('subject_id', $subject->subject_id)->get() as $allocation) {
                $have = Assessment::query()->where('exam_id', $exam->id)->where('allocation_id', $allocation->id)->pluck('paper_number')->all();

                foreach ($subject->papers as $paper) {
                    if (in_array($paper['number'], $have, true)) {
                        continue;
                    }

                    $title = count($subject->papers) === 1 ? $exam->name : $exam->name.' · '.$paper['name'];
                    if (Assessment::query()->where('allocation_id', $allocation->id)->where('term_id', $exam->term_id)->where('title', $title)->exists()) {
                        throw ValidationException::withMessages(['name' => __('ui.exams.errors.title_taken', ['title' => $title])]);
                    }

                    Assessment::query()->create([
                        'term_id' => $exam->term_id,
                        'allocation_id' => $allocation->id,
                        'grading_scheme_id' => $subject->grading_scheme_id,
                        'exam_id' => $exam->id,
                        'paper_number' => $paper['number'],
                        'type' => AssessmentType::from($exam->kind->value),
                        'title' => $title,
                        'out_of' => $paper['out_of'],
                        'created_by_user_id' => Auth::id(),
                    ]);
                    $made++;
                }
            }
        }

        return $made;
    }
}
