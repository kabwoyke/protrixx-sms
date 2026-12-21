<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\NationalResult;
use App\Domain\Assessment\NationalExam;
use App\Domain\Learners\Models\Learner;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Records results typed in or imported. A dry run says what each row would do and writes nothing.
 * A row for a subject already recorded that year replaces it, and says so first.
 */
final class SaveNationalResults
{
    public const COLUMNS = ['admission_no', 'exam', 'year', 'subject', 'level', 'score'];

    /**
     * @param  array<int, array<string, string>>  $rows  keyed by the number to report them by
     * @return list<array{row: int, admission_no: string, subject: string, status: 'new'|'update'|'same'|'error', error: string}>
     */
    public function handle(array $rows, bool $dryRun): array
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        return DB::transaction(function () use ($rows, $dryRun): array {
            $learners = Learner::query()->whereIn('admission_no', array_values(array_unique(array_map(fn (array $r): string => trim($r['admission_no'] ?? ''), $rows))))
                ->get(['id', 'tenant_id', 'admission_no', 'processing_restricted_at'])->keyBy(fn (Learner $l): string => mb_strtolower($l->admission_no));
            $existing = NationalResult::query()->whereIn('learner_id', $learners->pluck('id'))->get()
                ->keyBy(fn (NationalResult $r): string => $this->key($r->learner_id, $r->exam->value, $r->year, $r->subject));

            $report = [];
            $seen = [];
            foreach ($rows as $number => $row) {
                $row = array_map(fn (string $value): string => trim($value), $row);
                $row['exam'] = mb_strtolower($row['exam'] ?? '');
                $entry = ['row' => $number, 'admission_no' => $row['admission_no'] ?? '', 'subject' => $row['subject'] ?? '', 'status' => 'error', 'error' => ''];

                $validator = Validator::make(array_map(fn (string $value): ?string => $value === '' ? null : $value, $row), [
                    'admission_no' => ['required', 'string', 'max:40'],
                    'exam' => ['required', Rule::enum(NationalExam::class)],
                    'year' => ['required', 'integer', 'between:2000,'.now()->year],
                    'subject' => ['required', 'string', 'max:120'],
                    'level' => ['required_without:score', 'nullable', 'string', 'max:10'],
                    'score' => ['nullable', 'regex:/^[0-9]{1,3}(\.[0-9]{1,6})?$/', 'numeric', 'max:100'],
                ], [], collect(self::COLUMNS)->mapWithKeys(fn (string $c): array => [$c => __('ui.national.columns.'.$c)])->all());

                if ($validator->fails()) {
                    $report[] = ['error' => implode(' ', $validator->errors()->all())] + $entry;

                    continue;
                }

                $data = $validator->validated();
                $learner = $learners->get(mb_strtolower($data['admission_no']));
                if ($learner === null || $learner->processing_restricted_at !== null) {
                    $report[] = ['error' => (string) __($learner === null ? 'ui.national.unknown_learner' : 'ui.national.restricted')] + $entry;

                    continue;
                }

                $key = $this->key($learner->id, $data['exam'], (int) $data['year'], $data['subject']);
                if (isset($seen[$key])) {
                    $report[] = ['error' => (string) __('ui.national.repeated')] + $entry;

                    continue;
                }
                $seen[$key] = true;

                $record = $existing->get($key) ?? new NationalResult(['learner_id' => $learner->id, 'exam' => $data['exam'], 'year' => (int) $data['year'], 'subject' => $data['subject']]);
                $record->fill(['level' => isset($data['level']) ? mb_strtoupper($data['level']) : null, 'score' => $data['score'] ?? null]);
                $status = ! $record->exists ? 'new' : ($record->isDirty(['level', 'score']) ? 'update' : 'same');

                if (! $dryRun && $status !== 'same') {
                    $record->fill(['entered_by_user_id' => Auth::id()])->save();
                }
                $report[] = ['status' => $status] + $entry;
            }

            return $report;
        });
    }

    public function delete(NationalResult $result): void
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);
        $result->delete();
    }

    private function key(string $learnerId, string $exam, int $year, string $subject): string
    {
        return mb_strtolower("{$learnerId}|{$exam}|{$year}|{$subject}");
    }
}
