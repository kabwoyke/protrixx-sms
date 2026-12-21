<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\LearnerComment;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\ReportAccess;
use App\Domain\Reports\ReportFiles;
use App\Domain\Reports\ReportStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** The class teacher's remark. It is the same term comment as on the ratings screen. */
final class SaveReportRemark
{
    public function __construct(private readonly ReportAccess $access, private readonly ReportFiles $files) {}

    /** @throws ValidationException */
    public function handle(Report $report, string $remark): void
    {
        Gate::authorize(PermissionCatalogue::REPORTS_PREPARE);
        $remark = trim($remark);
        Validator::make(['remark' => $remark], ['remark' => ['nullable', 'string', 'max:1000']])->validate();

        DB::transaction(function () use ($report, $remark): void {
            $report = $this->access->reports()->with('run')->whereKey($report->id)->lockForUpdate()->firstOrFail();
            if (! in_array($report->status, [ReportStatus::Draft, ReportStatus::Remarked], true)) {
                throw ValidationException::withMessages(['remark' => __('ui.reports.errors.signed')]);
            }

            $key = ['learner_id' => $report->learner_id, 'term_id' => $report->run->term_id];
            if ($remark === '') {
                LearnerComment::query()->where($key)->first()?->delete();
            } else {
                LearnerComment::query()->updateOrCreate($key, ['class_group_id' => $report->run->class_group_id, 'body' => $remark, 'entered_by_user_id' => Auth::id()]);
            }

            $this->files->forget($report);
            $report->snapshot = ['comment' => $remark === '' ? null : $remark] + $report->snapshot;
            $report->status = $remark === '' ? ReportStatus::Draft : ReportStatus::Remarked;
            $report->save();
        });
    }
}
