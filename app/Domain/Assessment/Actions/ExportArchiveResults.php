<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\ArchiveColumns;
use App\Domain\Assessment\Models\ArchiveResult;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Imports\HeavyRequest;
use App\Domain\Learners\Models\Learner;
use Illuminate\Support\Facades\Gate;

/** The whole archive in the import layout. Restricted learners are left out. Every export is recorded. */
final class ExportArchiveResults
{
    public function __construct(private readonly RecordAudit $audit) {}

    /** @return list<list<string>> the header row first */
    public function handle(): array
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);
        HeavyRequest::allow();

        $numbers = Learner::withTrashed()->whereNull('processing_restricted_at')->whereIn('id', ArchiveResult::query()->select('learner_id'))->pluck('admission_no', 'id');

        $rows = [];
        foreach (ArchiveResult::query()->orderBy('year')->orderBy('exam_type')->orderBy('level')->orderBy('term')->orderBy('subject')->orderBy('id')->cursor() as $r) {
            $number = $numbers->get($r->learner_id);
            if ($number !== null) {
                $rows[] = [(string) $number, $r->exam_type, (string) $r->year, $r->level, $r->term === 0 ? '' : (string) $r->term,
                    $r->subject, (string) $r->score, (string) $r->out_of, (string) $r->grade, (string) $r->points];
            }
        }
        usort($rows, fn (array $a, array $b): int => [$a[0], $a[2], $a[1], $a[3], $a[4], $a[5]] <=> [$b[0], $b[2], $b[1], $b[3], $b[4], $b[5]]);

        $this->audit->handle('archive.exported', null, null, ['rows' => count($rows)]);

        return [ArchiveColumns::ALL, ...$rows];
    }
}
