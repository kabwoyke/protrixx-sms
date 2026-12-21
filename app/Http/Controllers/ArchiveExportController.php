<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Assessment\Actions\ExportArchiveResults;
use App\Domain\Assessment\ArchiveColumns;
use App\Domain\Imports\SheetData;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** The archive as a CSV, or with ?template=1 just the column names. */
final class ArchiveExportController extends Controller
{
    public function __invoke(Request $request, ExportArchiveResults $export): BinaryFileResponse
    {
        $template = $request->boolean('template');

        return Spreadsheet::download(new SheetData($template ? [ArchiveColumns::ALL] : $export->handle()), $template ? 'archive-template.csv' : 'archive-results.csv', Excel::CSV);
    }
}
