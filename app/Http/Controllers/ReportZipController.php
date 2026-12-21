<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Reports\Actions\ZipReports;
use App\Domain\Reports\Models\ReportRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ReportZipController extends Controller
{
    public function __invoke(ReportRun $reportRun, ZipReports $zip): BinaryFileResponse|RedirectResponse
    {
        try {
            $path = $zip->handle($reportRun);
        } catch (ValidationException $e) {
            return redirect()->route('reports.show', $reportRun->id)->withErrors($e->errors());
        }

        return response()->download($path, 'report-cards.zip')->deleteFileAfterSend();
    }
}
