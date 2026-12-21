<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportRun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Whose report cards a person reaches: those who sign or manage reach every class, a class teacher
 * with reports:prepare only their own. Restricted learners' reports are reached by no one.
 */
final class ReportAccess
{
    /** @return Builder<ClassGroup> */
    public function classes(): Builder
    {
        $query = ClassGroup::query();
        if (Gate::any([P::REPORTS_MANAGE, P::REPORTS_SIGN])) {
            return $query;
        }

        $membershipId = Gate::allows(P::REPORTS_PREPARE)
            ? SchoolMembership::query()->where('user_id', Auth::id())->where('status', 'active')->value('id')
            : null;

        return $query->whereNotNull('class_teacher_membership_id')->where('class_teacher_membership_id', $membershipId);
    }

    /** @return Builder<ReportRun> */
    public function runs(): Builder
    {
        return ReportRun::query()->whereIn('class_group_id', $this->classes()->select('id'));
    }

    /** @return Builder<Report> */
    public function reports(): Builder
    {
        return Report::query()->whereIn('report_run_id', $this->runs()->select('id'))
            ->whereHas('learner', fn (Builder $q) => $q->whereNull('processing_restricted_at'));
    }
}
