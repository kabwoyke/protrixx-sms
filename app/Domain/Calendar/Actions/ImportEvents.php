<?php

declare(strict_types=1);

namespace App\Domain\Calendar\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Calendar\EventRules;
use App\Domain\Calendar\Models\CalendarEvent;
use App\Domain\Imports\UploadedSheet;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Throwable;

/**
 * Reads a calendar CSV. A dry run says what each row would do and writes nothing; a real run adds
 * the good rows that are not already there.
 */
final class ImportEvents
{
    public const COLUMNS = ['kind', 'title', 'starts_on', 'ends_on'];

    private const MAX_ROWS = 300;

    /**
     * @return list<array{row: int, title: string, starts_on: string, status: 'new'|'exists'|'error', error: string}>
     *
     * @throws ValidationException
     */
    public function handle(AcademicYear $year, UploadedFile $file, bool $dryRun): array
    {
        Gate::authorize(PermissionCatalogue::CALENDAR_MANAGE);
        Validator::make(['file' => $file], ['file' => ['required', 'file', 'extensions:csv', 'max:200']])->validate();
        $rows = $this->read($file);

        return DB::transaction(function () use ($year, $rows, $dryRun): array {
            $report = [];
            $seen = [];
            foreach ($rows as $number => $row) {
                $validator = EventRules::validator($year, $row);
                $entry = ['row' => $number, 'title' => $row['title'], 'starts_on' => $row['starts_on'], 'status' => 'error', 'error' => ''];

                if ($validator->fails()) {
                    $entry['error'] = implode(' ', $validator->errors()->all());
                    $report[] = $entry;

                    continue;
                }

                $data = $validator->validated();
                $key = mb_strtolower($data['kind'].'|'.$data['title'].'|'.$data['starts_on']);
                $exists = isset($seen[$key]) || CalendarEvent::query()->where('academic_year_id', $year->id)->where('kind', $data['kind'])
                    ->where('title', $data['title'])->whereDate('starts_on', $data['starts_on'])->exists();
                $seen[$key] = true;

                if (! $exists && ! $dryRun) {
                    CalendarEvent::query()->create($data + ['academic_year_id' => $year->id]);
                }
                $report[] = ['status' => $exists ? 'exists' : 'new'] + $entry;
            }

            return $report;
        });
    }

    /** @return array<int, array{kind: string, title: string, starts_on: string, ends_on: string}> keyed by sheet row number */
    private function read(UploadedFile $file): array
    {
        try {
            $sheet = Spreadsheet::toArray(new UploadedSheet, $file->getRealPath(), null, Excel::CSV)[0] ?? [];
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => __('ui.imports.unreadable')]);
        }

        $header = array_map(fn ($cell): string => mb_strtolower(trim((string) $cell, " \t\n\r\0\x0B\u{FEFF}")), $sheet[0] ?? []);
        $missing = array_diff(self::COLUMNS, $header);
        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => __('ui.imports.missing_columns', ['columns' => implode(', ', $missing)])]);
        }

        $rows = [];
        foreach (array_slice($sheet, 1, null, true) as $index => $cells) {
            $row = [];
            foreach (self::COLUMNS as $column) {
                $row[$column] = trim((string) ($cells[array_search($column, $header, true)] ?? ''));
            }
            if (implode('', $row) !== '') {
                $rows[$index + 1] = $row;
            }
        }

        if ($rows === [] || count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => __('ui.imports.row_count', ['max' => self::MAX_ROWS])]);
        }

        return $rows;
    }
}
