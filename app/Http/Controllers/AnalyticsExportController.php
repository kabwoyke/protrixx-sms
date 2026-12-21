<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Classes\Models\Level;
use App\Domain\Imports\SheetData;
use App\Domain\Reports\Actions\ExportAnalytics;
use App\Domain\School\Models\Term;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class AnalyticsExportController extends Controller
{
    public function __invoke(Level $level, Term $term, ExportAnalytics $export): BinaryFileResponse
    {
        return Spreadsheet::download(new SheetData($export->handle($level, $term)), 'analytics.csv', Excel::CSV);
    }
}
