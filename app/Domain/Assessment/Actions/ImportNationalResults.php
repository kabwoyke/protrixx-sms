<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Imports\UploadedSheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Throwable;

/** Reads a results CSV and hands its rows to SaveNationalResults, which authorises. */
final class ImportNationalResults
{
    /** One Grade 9 year of a few hundred learners, a row per subject. */
    private const MAX_ROWS = 3000;

    public function __construct(private readonly SaveNationalResults $save) {}

    /**
     * @return list<array{row: int, admission_no: string, subject: string, status: 'new'|'update'|'same'|'error', error: string}>
     *
     * @throws ValidationException
     */
    public function handle(UploadedFile $file, bool $dryRun): array
    {
        Validator::make(['file' => $file], ['file' => ['required', 'file', 'extensions:csv', 'max:500']])->validate();

        try {
            $sheet = Spreadsheet::toArray(new UploadedSheet, $file->getRealPath(), null, Excel::CSV)[0] ?? [];
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => __('ui.imports.unreadable')]);
        }

        $header = array_map(fn ($cell): string => mb_strtolower(trim((string) $cell, " \t\n\r\0\x0B\u{FEFF}")), $sheet[0] ?? []);
        $missing = array_diff(SaveNationalResults::COLUMNS, $header);
        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => __('ui.imports.missing_columns', ['columns' => implode(', ', $missing)])]);
        }

        $rows = [];
        foreach (array_slice($sheet, 1, null, true) as $index => $cells) {
            $row = [];
            foreach (SaveNationalResults::COLUMNS as $column) {
                $row[$column] = trim((string) ($cells[array_search($column, $header, true)] ?? ''));
            }
            if (implode('', $row) !== '') {
                $rows[$index + 1] = $row;
            }
        }

        if ($rows === [] || count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => __('ui.imports.row_count', ['max' => self::MAX_ROWS])]);
        }

        return $this->save->handle($rows, $dryRun);
    }
}
