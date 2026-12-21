<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Reports\Jobs\RenderReport;
use App\Domain\Reports\Models\ReportRun;
use App\Domain\Reports\ReportAccess;
use Illuminate\Support\Facades\Gate;

/**
 * Queues every report of a class that has no file yet: new ones, changed ones and ones that
 * failed. One already waiting is left alone unless it has waited so long that it was lost.
 */
final class RenderReports
{
    public const STALE_MINUTES = 15;

    public function __construct(private readonly ReportAccess $access) {}

    /** @return int how many were queued */
    public function handle(ReportRun $run): int
    {
        Gate::authorize(PermissionCatalogue::REPORTS_MANAGE);
        $run = $this->access->runs()->whereKey($run->id)->firstOrFail();

        $reports = $this->access->reports()->where('report_run_id', $run->id)->whereNull('file_path')
            ->where(fn ($q) => $q->whereNull('render_status')->orWhere('render_status', 'failed')
                ->orWhere('updated_at', '<', now()->subMinutes(self::STALE_MINUTES)))
            ->get();

        foreach ($reports as $report) {
            $report->fill(['render_status' => 'pending'])->save();
            RenderReport::dispatch($report->id)->afterCommit();
        }

        return $reports->count();
    }
}
