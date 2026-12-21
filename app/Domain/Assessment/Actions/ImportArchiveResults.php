<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\ArchiveColumns;
use App\Domain\Assessment\Grading\ScaledDecimal;
use App\Domain\Assessment\Models\ArchiveBatch;
use App\Domain\Assessment\Models\ArchiveResult;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Imports\BulkInsert;
use App\Domain\Imports\HeavyRequest;
use App\Domain\Imports\UploadedSheet;
use App\Domain\Learners\Models\Learner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;
use Throwable;

/**
 * Reads a CSV of old results, one learner, exam and subject per row. A dry run reports what would
 * happen; the import itself takes the whole file or none of it. A row already on record exactly is
 * skipped; one that differs is refused, because history is not edited.
 *
 * @phpstan-type Report array{total: int, new: int, same: int, errors: list<array{row: int, error: string}>, error_count: int, imported: bool}
 * @phpstan-type Values array{learner_id: string, exam_type: string, year: int, level: string, term: int, subject: string, score: string|null, out_of: int|null, grade: string|null, points: string|null}
 */
final class ImportArchiveResults
{
    private const MAX_ROWS = 10000;

    /** Enough to fix a file from; the rest are counted. */
    private const SHOWN_ERRORS = 100;

    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @return Report
     *
     * @throws ValidationException
     */
    public function handle(UploadedFile $file, bool $dryRun): array
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);
        Validator::make(['file' => $file], ['file' => ['required', 'file', 'extensions:csv', 'max:2048']])->validate();
        HeavyRequest::allow();

        $rows = $this->read($file);

        return DB::transaction(function () use ($rows, $file, $dryRun): array {
            $learners = [];
            foreach (array_chunk(array_values(array_unique(array_column($rows, 'admission_no'))), 500) as $numbers) {
                foreach (Learner::query()->whereIn('admission_no', $numbers)->get(['id', 'admission_no', 'processing_restricted_at']) as $learner) {
                    $learners[$learner->admission_no] = $learner;
                }
            }
            $existing = [];
            foreach (array_chunk(array_column($learners, 'id'), 500) as $ids) {
                foreach (ArchiveResult::query()->whereIn('learner_id', $ids)->get() as $result) {
                    $existing[$this->key($result->only(['learner_id', 'exam_type', 'year', 'level', 'term', 'subject']))] = $result;
                }
            }

            $errors = [];
            $new = [];
            $same = 0;
            $seen = [];
            foreach ($rows as $number => $row) {
                $learner = $learners[$row['admission_no']] ?? null;
                $values = $learner === null ? 'unknown_learner' : ($learner->processing_restricted_at !== null ? 'restricted' : $this->values($learner->id, $row));
                if (is_array($values)) {
                    $key = $this->key($values);
                    if (isset($seen[$key])) {
                        $values = 'repeated';
                    } else {
                        $seen[$key] = true;
                        $old = $existing[$key] ?? null;
                        if ($old === null) {
                            $new[] = $values;
                        } elseif ($old->only(['score', 'out_of', 'grade', 'points']) === array_intersect_key($values, array_flip(['score', 'out_of', 'grade', 'points']))) {
                            $same++;
                        } else {
                            $values = 'differs';
                        }
                    }
                }
                if (is_string($values)) {
                    $errors[] = ['row' => $number, 'error' => __('ui.archive.errors.'.$values)];
                }
            }

            $commit = ! $dryRun && $errors === [] && $new !== [];
            if ($commit) {
                $name = (string) preg_replace('/[^\p{L}\p{N}\.\-_ ]/u', '', basename($file->getClientOriginalName()));
                $batch = ArchiveBatch::query()->create(['original_name' => mb_substr($name, 0, 150), 'total_rows' => count($new), 'created_by_user_id' => Auth::id()]);
                BulkInsert::into(ArchiveResult::class, array_map(fn (array $values): array => $values + ['archive_batch_id' => $batch->id], $new));
                $this->audit->handle('archive.imported', $batch, null, ['rows' => count($new)]);
            }

            return [
                'total' => count($rows), 'new' => count($new), 'same' => $same,
                'errors' => array_slice($errors, 0, self::SHOWN_ERRORS), 'error_count' => count($errors), 'imported' => $commit,
            ];
        });
    }

    /**
     * @param  array<string, string>  $row
     * @return Values|string the values to keep, or what is wrong
     */
    private function values(string $learnerId, array $row): array|string
    {
        $type = mb_strtolower($row['exam_type']);
        if (! in_array($type, ArchiveColumns::EXAM_TYPES, true)) {
            return 'exam_type';
        }

        if (preg_match('/^(19[6-9][0-9]|20[0-9]{2})$/', $row['year']) !== 1) {
            return 'year';
        }

        $level = $row['level'];
        $highest = ['std' => 8, 'form' => 4][$type] ?? 0;
        if ($highest === 0 ? $level !== '' : preg_match('/^[1-'.$highest.']$/', $level) !== 1) {
            return 'level';
        }

        if ($row['term'] !== '' && preg_match('/^[1-3]$/', $row['term']) !== 1) {
            return 'term';
        }

        if ($row['subject'] === '' || mb_strlen($row['subject']) > 60) {
            return 'subject';
        }

        $score = $row['score'] === '' ? null : $row['score'];
        $outOf = $row['out_of'] === '' ? null : $row['out_of'];
        $grade = $row['grade'] === '' ? null : $row['grade'];
        $points = $row['points'] === '' ? null : $row['points'];

        if ($score === null && $grade === null) {
            return 'empty';
        }
        if ($outOf !== null && (preg_match('/^[0-9]{1,4}$/', $outOf) !== 1 || (int) $outOf < 1 || (int) $outOf > 1000)) {
            return 'out_of';
        }
        if ($score !== null && (ScaledDecimal::parse($score) === null || strlen($score) > 17 || ($outOf !== null && ScaledDecimal::parse($score) > (int) $outOf * ScaledDecimal::FACTOR))) {
            return 'score';
        }
        if ($grade !== null && mb_strlen($grade) > 5) {
            return 'grade';
        }
        if ($points !== null && (ScaledDecimal::parse($points) === null || strlen($points) > 17)) {
            return 'points';
        }

        return [
            'learner_id' => $learnerId, 'exam_type' => $type, 'year' => (int) $row['year'], 'level' => $level,
            'term' => (int) $row['term'], 'subject' => $row['subject'],
            'score' => $score, 'out_of' => $outOf === null ? null : (int) $outOf, 'grade' => $grade, 'points' => $points,
        ];
    }

    /** @param array<string, mixed> $values */
    private function key(array $values): string
    {
        return implode('|', [$values['learner_id'], $values['exam_type'], $values['year'], $values['level'], $values['term'], mb_strtolower((string) $values['subject'])]);
    }

    /**
     * @return array<int, array<string, string>> sheet row number => values by column
     *
     * @throws ValidationException
     */
    private function read(UploadedFile $file): array
    {
        try {
            $sheet = Spreadsheet::toArray(new UploadedSheet, $file->getRealPath(), null, Excel::CSV)[0] ?? [];
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => __('ui.imports.unreadable')]);
        }

        $header = array_map(fn (mixed $cell): string => mb_strtolower(trim((string) $cell, " \t\n\r\0\x0B\u{FEFF}")), $sheet[0] ?? []);
        $missing = array_diff(ArchiveColumns::ALL, $header);
        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => __('ui.imports.missing_columns', ['columns' => implode(', ', $missing)])]);
        }

        $rows = [];
        foreach (array_slice($sheet, 1, null, true) as $index => $cells) {
            $row = [];
            foreach (ArchiveColumns::ALL as $column) {
                // Take off the guard the export puts before anything a spreadsheet would run.
                $row[$column] = (string) preg_replace('/^\'(?=[=+\-@])/', '', trim((string) ($cells[array_search($column, $header, true)] ?? '')));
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
