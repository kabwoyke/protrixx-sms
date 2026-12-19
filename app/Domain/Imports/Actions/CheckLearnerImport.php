<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Imports\BulkInsert;
use App\Domain\Imports\HeavyRequest;
use App\Domain\Imports\LearnerColumns;
use App\Domain\Imports\LearnerRowChecker;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\UploadedSheet;
use App\Support\Tenancy\Tenancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Throwable;

/**
 * The dry run: reads an uploaded sheet and records what is wrong with each row. Nothing about
 * learners changes. The uploaded file itself is not kept.
 */
final class CheckLearnerImport
{
    public const MAX_ROWS = 5000;

    public const MAX_KB = 5120;

    /**
     * @throws ValidationException
     */
    public function handle(UploadedFile $file, ?string $academicYearId): ImportBatch
    {
        Gate::authorize(PermissionCatalogue::IMPORTS_RUN);

        Validator::make(['file' => $file, 'academic_year_id' => $academicYearId], [
            'file' => ['required', 'file', 'extensions:csv,xlsx', 'max:'.self::MAX_KB],
            'academic_year_id' => ['nullable', Rule::exists('academic_years', 'id')->where('tenant_id', Tenancy::current())],
        ])->validate();

        HeavyRequest::allow();
        $rows = $this->read($file);
        $checker = new LearnerRowChecker($academicYearId);

        return DB::transaction(function () use ($rows, $checker, $file, $academicYearId): ImportBatch {
            $name = (string) preg_replace('/[^\p{L}\p{N}\.\-_ ]/u', '', basename($file->getClientOriginalName()));
            $batch = ImportBatch::query()->create([
                'academic_year_id' => $academicYearId, 'original_name' => mb_substr($name, 0, 150), 'total_rows' => count($rows), 'created_by_user_id' => Auth::id(),
            ]);

            $checked = [];
            $bad = 0;
            foreach ($rows as $number => $row) {
                $result = $checker->check($row);
                $bad += $result['errors'] === [] ? 0 : 1;
                $checked[] = [
                    'import_batch_id' => $batch->id, 'row_number' => $number, 'data' => $result['data'],
                    'errors' => $result['errors'] === [] ? null : $result['errors'],
                ];
            }
            BulkInsert::into(ImportRow::class, $checked);

            $batch->fill(['error_rows' => $bad])->save();

            return $batch;
        });
    }

    /**
     * @return array<int, array<string, string>> sheet row number => values by column name
     *
     * @throws ValidationException
     */
    private function read(UploadedFile $file): array
    {
        $type = mb_strtolower($file->getClientOriginalExtension()) === 'xlsx' ? Excel::XLSX : Excel::CSV;

        try {
            $sheet = Spreadsheet::toArray(new UploadedSheet, $file->getRealPath(), null, $type)[0] ?? [];
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => __('ui.imports.unreadable')]);
        }

        $header = array_map(fn (mixed $cell): string => mb_strtolower(trim((string) preg_replace('/^\x{FEFF}/u', '', (string) $cell))), array_shift($sheet) ?? []);
        $missing = array_diff(LearnerColumns::REQUIRED, $header);
        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => __('ui.imports.missing_columns', ['columns' => implode(', ', $missing)])]);
        }

        $rows = [];
        foreach ($sheet as $index => $cells) {
            $row = [];
            foreach ($header as $position => $column) {
                if (in_array($column, LearnerColumns::ALL, true)) {
                    $row[$column] = trim((string) ($cells[$position] ?? ''));
                }
            }
            if (implode('', $row) !== '') {
                $rows[$index + 2] = $row;
            }
        }

        if ($rows === [] || count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => __('ui.imports.row_count', ['max' => self::MAX_ROWS])]);
        }

        return $rows;
    }
}
