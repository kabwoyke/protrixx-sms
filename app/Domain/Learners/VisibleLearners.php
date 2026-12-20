<?php

declare(strict_types=1);

namespace App\Domain\Learners;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Which learners and classes the signed-in person may see. Holding learners:view-all means all of
 * this school's; without it, only the classes they are class teacher of and the learners currently
 * enrolled in them. Every screen and download that shows learner data starts from here.
 */
final class VisibleLearners
{
    /** @return Builder<Learner> */
    public function query(): Builder
    {
        $query = Learner::query();
        $this->constrain($query);

        return $query;
    }

    /**
     * Narrows a learner query someone else started (search) to the same learners.
     *
     * @param  Builder<Learner>  $query
     */
    public function constrain(Builder $query): void
    {
        if ($this->seesAll()) {
            return;
        }

        $classIds = $this->ownClasses()->pluck('id');

        $query->whereHas('enrolments', fn ($e) => $e->where('status', 'active')->whereIn('class_group_id', $classIds));
    }

    /** @return Builder<ClassGroup> */
    public function classes(): Builder
    {
        return $this->seesAll() ? ClassGroup::query() : $this->ownClasses();
    }

    private function seesAll(): bool
    {
        return Gate::allows(PermissionCatalogue::LEARNERS_VIEW_ALL);
    }

    /** @return Builder<ClassGroup> */
    private function ownClasses(): Builder
    {
        $membershipId = SchoolMembership::query()->where('user_id', Auth::id())->where('status', 'active')->value('id');

        return ClassGroup::query()->whereNotNull('class_teacher_membership_id')->where('class_teacher_membership_id', $membershipId);
    }
}
