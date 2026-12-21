<?php

declare(strict_types=1);

namespace App\Domain\Reports\Jobs;

use App\Domain\Reports\Models\Report;
use App\Domain\Reports\ReportDocument;
use App\Domain\Reports\ReportFiles;
use App\Domain\Reports\ReportStatus;
use App\Support\Tenancy\TenantAware;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/** Draws one report card to a file. One report to a job, so one failure holds up no other. */
final class RenderReport implements ShouldQueue
{
    use Queueable;
    use TenantAware;

    public int $tries = 3;

    public int $backoff = 10;

    public int $timeout = 120;

    public function __construct(public readonly string $reportId)
    {
        $this->captureTenant();
    }

    public function handle(ReportDocument $document, ReportFiles $files): void
    {
        $report = Report::query()->with('learner')->whereKey($this->reportId)->first();
        if ($report === null || $report->render_status !== 'pending' || $report->learner->processing_restricted_at !== null) {
            return;
        }

        $printed = $this->fingerprint($report);
        $path = $files->path($report);
        $document->pdf($report)->disk(ReportFiles::DISK)->save($path);

        DB::transaction(function () use ($printed, $path): void {
            $report = Report::query()->whereKey($this->reportId)->lockForUpdate()->first();
            // Changed while it was being drawn: what was drawn is out of date.
            if ($report === null || $report->render_status !== 'pending' || $this->fingerprint($report) !== $printed) {
                Storage::disk(ReportFiles::DISK)->delete($path);

                return;
            }
            $report->fill(['file_path' => $path, 'render_status' => 'done'])->save();
        });
    }

    public function failed(?Throwable $exception): void
    {
        Report::query()->whereKey($this->reportId)->where('render_status', 'pending')->update(['render_status' => 'failed']);
    }

    private function fingerprint(Report $report): string
    {
        $content = json_encode([$report->snapshot, $report->status === ReportStatus::Published ? 'signed' : $report->status->value, $report->head_remark, $report->signature_path, $report->stamp_path]);
        if ($content === false) {
            throw new RuntimeException('A report could not be encoded.');
        }

        return hash('sha256', $content);
    }
}
