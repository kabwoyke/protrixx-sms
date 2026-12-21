<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Reports\Models\ReportRun;
use App\Domain\Reports\ReportAccess;
use App\Domain\Reports\ReportFiles;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

/** A class's report cards in one file. All or none: a class set with gaps is not handed out. */
final class ZipReports
{
    public function __construct(private readonly ReportAccess $access, private readonly RecordAudit $audit) {}

    /**
     * @return string path of a temporary file for the caller to send and delete
     *
     * @throws ValidationException
     */
    public function handle(ReportRun $run): string
    {
        Gate::authorize(PermissionCatalogue::REPORTS_MANAGE);
        $run = $this->access->runs()->whereKey($run->id)->firstOrFail();
        $reports = $this->access->reports()->with('learner')->where('report_run_id', $run->id)->get();
        $disk = Storage::disk(ReportFiles::DISK);

        if ($reports->isEmpty() || $reports->contains(fn ($r): bool => $r->file_path === null || ! $disk->exists($r->file_path))) {
            throw ValidationException::withMessages(['run' => __('ui.reports.errors.not_ready')]);
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'reports');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The download could not be put together.');
        }
        foreach ($reports as $report) {
            $name = preg_replace('/[^A-Za-z0-9\-]+/', '-', $report->learner->admission_no.' '.$report->learner->fullName());
            $zip->addFromString(trim((string) $name, '-').'.pdf', (string) $disk->get((string) $report->file_path));
        }
        $zip->close();

        $this->audit->handle('reports.downloaded', $run, null, ['reports' => $reports->count()]);

        return $path;
    }
}
