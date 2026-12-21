<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Assessment\Actions\SaveNationalResults;
use App\Domain\Imports\SheetData;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** A blank results sheet with the column names. */
final class NationalResultsTemplateController extends Controller
{
    public function __invoke(): BinaryFileResponse
    {
        return Spreadsheet::download(new SheetData([SaveNationalResults::COLUMNS]), 'national-results-template.csv', Excel::CSV);
    }
}
