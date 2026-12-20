<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Calendar\Actions\ImportEvents;
use App\Domain\Imports\SheetData;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** A blank calendar sheet with the column names. It holds no dates: the school supplies them. */
final class CalendarTemplateController extends Controller
{
    public function __invoke(): BinaryFileResponse
    {
        return Spreadsheet::download(new SheetData([ImportEvents::COLUMNS]), 'calendar-template.csv', Excel::CSV);
    }
}
