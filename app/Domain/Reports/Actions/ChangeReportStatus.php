<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Platform\SupportSession;
use App\Domain\Reports\Models\ReportRun;
use App\Domain\Reports\ReportAccess;
use App\Domain\Reports\ReportFiles;
use App\Domain\Reports\ReportStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Sign, take a signature back, publish and unpublish. Each moves only the reports of a class that
 * are at the step before, and says how many moved. A support session may do none of these.
 */
final class ChangeReportStatus
{
    public function __construct(
        private readonly ReportAccess $access,
        private readonly ReportFiles $files,
        private readonly RecordAudit $audit,
    ) {}

    /**
     * @param  list<string>|null  $ids  null for the whole class
     *
     * @throws ValidationException
     */
    public function sign(ReportRun $run, ?array $ids = null, string $headRemark = ''): int
    {
        Gate::authorize(PermissionCatalogue::REPORTS_SIGN);
        $headRemark = trim($headRemark);
        Validator::make(['head_remark' => $headRemark], ['head_remark' => ['nullable', 'string', 'max:500']])->validate();
        $school = Tenant::current();

        return $this->move($run, $ids, ReportStatus::Remarked, ReportStatus::Signed, 'reports.signed', [
            'head_remark' => $headRemark === '' ? null : $headRemark,
            'signed_by_user_id' => Auth::id(),
            'signed_at' => now(),
            'signature_path' => $school->signature_path,
            'stamp_path' => $school->stamp_path,
        ]);
    }

    /** @param  list<string>|null  $ids */
    public function unsign(ReportRun $run, ?array $ids = null): int
    {
        Gate::authorize(PermissionCatalogue::REPORTS_SIGN);

        return $this->move($run, $ids, ReportStatus::Signed, ReportStatus::Remarked, 'reports.unsigned', [
            'signed_by_user_id' => null, 'signed_at' => null, 'signature_path' => null, 'stamp_path' => null,
        ]);
    }

    /** @param  list<string>|null  $ids */
    public function publish(ReportRun $run, ?array $ids = null): int
    {
        Gate::authorize(PermissionCatalogue::REPORTS_MANAGE);

        return $this->move($run, $ids, ReportStatus::Signed, ReportStatus::Published, 'reports.published', ['published_at' => now()]);
    }

    /** @param  list<string>|null  $ids */
    public function unpublish(ReportRun $run, ?array $ids = null): int
    {
        Gate::authorize(PermissionCatalogue::REPORTS_MANAGE);

        return $this->move($run, $ids, ReportStatus::Published, ReportStatus::Signed, 'reports.unpublished', ['published_at' => null]);
    }

    /**
     * @param  list<string>|null  $ids
     * @param  array<string, mixed>  $values
     */
    private function move(ReportRun $run, ?array $ids, ReportStatus $from, ReportStatus $to, string $action, array $values): int
    {
        SupportSession::forbid();

        return DB::transaction(function () use ($run, $ids, $from, $to, $action, $values): int {
            $run = $this->access->runs()->whereKey($run->id)->lockForUpdate()->firstOrFail();
            $reports = $this->access->reports()->where('report_run_id', $run->id)->where('status', $from)
                ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->lockForUpdate()->get();

            foreach ($reports as $report) {
                // Publishing does not change what is printed; signing does.
                if ($to !== ReportStatus::Published && $from !== ReportStatus::Published) {
                    $this->files->forget($report);
                }
                $report->fill($values + ['status' => $to])->save();
            }

            if ($reports->isNotEmpty()) {
                $this->audit->handle($action, $run, null, ['reports' => $reports->count()]);
            }

            return $reports->count();
        });
    }
}
