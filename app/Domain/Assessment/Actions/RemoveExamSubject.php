<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\ExamSubject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Takes a subject out of an exam, while its mark sheets are still empty. */
final class RemoveExamSubject
{
    public function __construct(private readonly RemoveExamSheets $remove) {}

    /** @throws ValidationException */
    public function handle(ExamSubject $examSubject): void
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        DB::transaction(function () use ($examSubject): void {
            $row = ExamSubject::query()->with('subject')->whereKey($examSubject->id)->firstOrFail();
            $this->remove->handle(Assessment::query()->where('exam_id', $row->exam_id)->whereIn('allocation_id', $row->subject->allocations()->select('id')));
            $row->delete();
        });
    }
}
