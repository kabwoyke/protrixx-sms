<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Platform\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Whose learners the signed-in person may rate and comment on: assessments:manage reaches every
 * CBC class, a class teacher only their own. Teaching a subject in a class is not enough.
 */
final class RatingAccess
{
    /** @return Builder<ClassGroup> */
    public function classes(): Builder
    {
        $query = ClassGroup::query()->whereHas('level', fn (Builder $q) => $q->where('band', '!=', 'legacy'));

        if (Gate::allows(PermissionCatalogue::ASSESSMENTS_MANAGE)) {
            return $query;
        }

        $membershipId = Gate::allows(PermissionCatalogue::ASSESSMENTS_ENTER)
            ? SchoolMembership::query()->where('user_id', Auth::id())->where('status', 'active')->value('id')
            : null;

        return $query->whereNotNull('class_teacher_membership_id')->where('class_teacher_membership_id', $membershipId);
    }
}
