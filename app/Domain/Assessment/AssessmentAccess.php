<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Platform\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Whose assessments the signed-in person may work on. assessments:manage reaches every class;
 * assessments:enter only the subjects this person is allocated to teach. Every assessment screen
 * and sync request starts from here.
 */
final class AssessmentAccess
{
    /** @return Builder<SubjectAllocation> */
    public function allocations(): Builder
    {
        $query = SubjectAllocation::query();

        if (Gate::allows(PermissionCatalogue::ASSESSMENTS_MANAGE)) {
            return $query;
        }

        $membershipId = Gate::allows(PermissionCatalogue::ASSESSMENTS_ENTER)
            ? SchoolMembership::query()->where('user_id', Auth::id())->where('status', 'active')->value('id')
            : null;

        return $query->whereNotNull('teacher_membership_id')->where('teacher_membership_id', $membershipId);
    }

    /** @return Builder<Assessment> */
    public function assessments(): Builder
    {
        return Assessment::query()->whereIn('allocation_id', $this->allocations()->select('id'));
    }
}
