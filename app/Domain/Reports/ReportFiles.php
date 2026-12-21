<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Reports\Models\Report;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** The stored PDFs. A file is only ever a copy of what the row says: anything that changes the row drops it. */
final class ReportFiles
{
    public const DISK = 'local';

    public function path(Report $report): string
    {
        return "tenants/{$report->tenant_id}/reports/{$report->report_run_id}/{$report->id}-".bin2hex(random_bytes(6)).'.pdf';
    }

    /** Clears the row's file, and deletes it once the change is committed. */
    public function forget(Report $report): void
    {
        $path = $report->file_path;
        $report->file_path = null;
        $report->render_status = null;

        if ($path !== null) {
            DB::afterCommit(fn () => Storage::disk(self::DISK)->delete($path));
        }
    }
}
