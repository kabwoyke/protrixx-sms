<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Imports\Actions\ExportLearners;
use App\Domain\Imports\LearnerColumns;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\SheetData;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** The learner spreadsheets: the blank template, the two exports and an import's error report. */
final class LearnerSheetController extends Controller
{
    public function template(string $type): BinaryFileResponse
    {
        return $this->sheet([LearnerColumns::ALL], 'learners-template', $type);
    }

    public function export(string $type, ExportLearners $export): BinaryFileResponse
    {
        return $this->sheet($export->handle('full'), 'learners-'.now()->format('Y-m-d'), $type);
    }

    public function nemis(string $type, ExportLearners $export): BinaryFileResponse
    {
        return $this->sheet($export->handle('nemis'), 'nemis-STUB-check-before-use-'.now()->format('Y-m-d'), $type);
    }

    /** Row numbers and what is wrong, without repeating the learners' details. */
    public function errors(ImportBatch $batch): BinaryFileResponse
    {
        $rows = [['row', 'problem']];
        foreach (ImportRow::query()->where('import_batch_id', $batch->id)->whereNotNull('errors')->orderBy('row_number')->get() as $row) {
            foreach ($row->errors ?? [] as $error) {
                $rows[] = [(string) $row->row_number, $error];
            }
        }

        return $this->sheet($rows, 'import-errors', 'csv');
    }

    /** @param list<list<string>> $rows */
    private function sheet(array $rows, string $name, string $type): BinaryFileResponse
    {
        abort_unless(in_array($type, ['csv', 'xlsx'], true), 404);

        return Spreadsheet::download(new SheetData($rows), "{$name}.{$type}", $type === 'csv' ? Excel::CSV : Excel::XLSX);
    }
}
