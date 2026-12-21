<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Assessment\AssessmentAccess;
use App\Domain\Assessment\AssessmentStatus;
use App\Domain\Assessment\EntryGrader;
use App\Domain\Assessment\EntryView;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\SyncOperation;
use App\Domain\Assessment\Roster;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Applies changes from a mark grid, in order. Each change carries a key: sending it again changes
 * nothing. A change made without having seen the newest value still wins, and the value it replaced
 * is kept on the row for someone to check.
 *
 * @phpstan-import-type Entry from EntryView
 *
 * @phpstan-type Change array{key: string, learner_id: string, score: string|null, level: string|null, absent: bool, base_revision: int, exempt: bool}
 * @phpstan-type Outcome array{key: string, learner_id: string, status: string, code: string|null, entry: Entry|null}
 */
final class SaveResults
{
    public function __construct(
        private readonly AssessmentAccess $access,
        private readonly Roster $roster,
        private readonly EntryGrader $grader,
    ) {}

    /**
     * @param  array<mixed>  $input  changes: a list of {key, learner_id, score, level, absent, base_revision, exempt?}
     * @return list<Outcome>
     *
     * @throws ValidationException
     */
    public function handle(Assessment $assessment, array $input): array
    {
        /** @var array{changes: list<array<string, mixed>>} $data */
        $data = Validator::make($input, [
            'changes' => ['required', 'array', 'list', 'max:500'],
            'changes.*.key' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
            'changes.*.learner_id' => ['required', 'string', 'max:26'],
            'changes.*.score' => ['present', 'nullable', 'string', 'max:17'],
            'changes.*.level' => ['present', 'nullable', 'string', 'max:20'],
            'changes.*.absent' => ['required', 'boolean'],
            // Absent from a page loaded before exempt existed.
            'changes.*.exempt' => ['sometimes', 'boolean'],
            'changes.*.base_revision' => ['required', 'integer', 'min:0'],
        ])->validate();

        $id = $this->access->assessments()->whereKey($assessment->id)->firstOrFail()->id;

        return DB::transaction(function () use ($id, $data): array {
            // One writer at a time per assessment, and no write can slip past a submit or lock.
            $assessment = Assessment::query()->with('scheme')->whereKey($id)->lockForUpdate()->firstOrFail();
            $onList = array_flip(array_column($this->roster->for($assessment)['learners'], 'id'));

            $outcomes = [];
            foreach ($data['changes'] as $raw) {
                $change = [
                    'key' => (string) $raw['key'],
                    'learner_id' => (string) $raw['learner_id'],
                    'score' => $raw['score'] === null ? null : (string) $raw['score'],
                    'level' => $raw['level'] === null ? null : (string) $raw['level'],
                    'absent' => (bool) $raw['absent'],
                    'base_revision' => (int) $raw['base_revision'],
                    'exempt' => (bool) ($raw['exempt'] ?? false),
                ];
                $outcomes[] = $this->apply($assessment, $change, isset($onList[$change['learner_id']]));
            }

            return $outcomes;
        });
    }

    /**
     * @param  Change  $change
     * @return Outcome
     */
    private function apply(Assessment $assessment, array $change, bool $onList): array
    {
        $row = $onList ? AssessmentResult::query()->where('assessment_id', $assessment->id)->where('learner_id', $change['learner_id'])->first() : null;
        $outcome = fn (string $status, ?string $code = null, ?AssessmentResult $entry = null): array => [
            'key' => $change['key'], 'learner_id' => $change['learner_id'], 'status' => $status, 'code' => $code,
            'entry' => $entry === null ? null : EntryView::of($entry),
        ];

        // `exempt` counts only when set, so a change sent before it existed still matches its retry.
        $sent = array_diff_key($change, $change['exempt'] ? ['key' => true] : ['key' => true, 'exempt' => true]);
        $hash = hash('sha256', json_encode([$assessment->id, ...array_values($sent)], JSON_THROW_ON_ERROR));
        $done = SyncOperation::query()->where('idempotency_key', $change['key'])->first();
        if ($done !== null) {
            return $done->user_id === Auth::id() && $done->payload_hash === $hash
                ? $outcome($done->status, null, $row)
                : $outcome('rejected', 'key_reused', $row);
        }

        // Refusals are not remembered: they changed nothing, so they may be tried again.
        if ($assessment->status !== AssessmentStatus::Draft) {
            return $outcome('rejected', 'closed', $row);
        }
        if (! $onList) {
            return $outcome('rejected', 'not_on_list');
        }

        $values = $this->grader->grade($assessment, $change['score'], $change['level'], $change['absent'], $change['exempt']);
        if (is_string($values)) {
            return $outcome('rejected', $values, $row);
        }

        $unseen = $row !== null && $change['base_revision'] < $row->revision;
        $differs = $row !== null && ($row->score !== $values['score'] || $row->level !== $values['level'] || $row->is_absent !== $values['is_absent'] || $row->is_exempt !== $values['is_exempt']);
        $status = 'applied';

        // An unseen change to the same value has nothing to do, and must not clear a flag.
        if (! $unseen || $differs) {
            $conflict = null;
            if ($row !== null && $unseen) {
                $conflict = ['score' => $row->score, 'level' => $row->score === null ? $row->level : null, 'absent' => $row->is_absent, 'exempt' => $row->is_exempt];
                $status = 'conflict';
            }

            $row ??= new AssessmentResult(['assessment_id' => $assessment->id, 'learner_id' => $change['learner_id'], 'revision' => 0]);
            $row->fill($values + ['revision' => $row->revision + 1, 'conflict' => $conflict, 'entered_by_user_id' => Auth::id()])->save();
        }

        SyncOperation::query()->create(['user_id' => Auth::id(), 'idempotency_key' => $change['key'], 'payload_hash' => $hash, 'status' => $status]);

        return $outcome($status, null, $row);
    }
}
