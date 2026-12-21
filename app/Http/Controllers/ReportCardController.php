<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Reports\Models\Report;
use App\Domain\Reports\ReportAccess;
use App\Domain\Reports\ReportDocument;
use App\Domain\Reports\ReportFiles;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** One report card: the stored file if it is current, otherwise drawn now and not kept. */
final class ReportCardController extends Controller
{
    public function __invoke(Report $report, ReportAccess $access, ReportDocument $document): Response|Responsable
    {
        $report = $access->reports()->with('learner')->whereKey($report->id)->firstOrFail();
        $name = 'report-'.str_replace('/', '-', $report->learner->admission_no).'.pdf';

        if ($report->file_path !== null && Storage::disk(ReportFiles::DISK)->exists($report->file_path)) {
            return Storage::disk(ReportFiles::DISK)->download($report->file_path, $name);
        }

        return $document->pdf($report)->download($name);
    }
}
