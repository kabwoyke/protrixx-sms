<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Assessment\Actions\ExportExamResults;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Imports\SheetData;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ExamResultsExportController extends Controller
{
    public function __invoke(Request $request, ExportExamResults $export, string $exam): BinaryFileResponse
    {
        $found = Exam::query()->whereKey($exam)->firstOrFail();
        $compare = $request->string('compare')->toString();
        $class = $request->string('class')->toString();

        $rows = $export->handle($found, $class === '' ? null : $class, $compare === '' ? null : Exam::query()->where('level_id', $found->level_id)->whereKey($compare)->firstOrFail());

        return Spreadsheet::download(new SheetData($rows), 'exam-results.csv', Excel::CSV);
    }
}
