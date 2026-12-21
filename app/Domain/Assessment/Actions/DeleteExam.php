<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\ExamSubject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Only an exam with no marks, and not one a combined exam is built from. */
final class DeleteExam
{
    public function __construct(private readonly RemoveExamSheets $remove) {}

    /** @throws ValidationException */
    public function handle(Exam $exam): void
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        DB::transaction(function () use ($exam): void {
            $exam = Exam::query()->whereKey($exam->id)->lockForUpdate()->firstOrFail();

            $used = Exam::query()->whereNotNull('components')->get()
                ->contains(fn (Exam $other): bool => in_array($exam->id, array_column($other->components ?? [], 'exam_id'), true));
            if ($used) {
                throw ValidationException::withMessages(['exam' => __('ui.exams.errors.in_combined')]);
            }

            $this->remove->handle(Assessment::query()->where('exam_id', $exam->id));
            ExamSubject::query()->where('exam_id', $exam->id)->get()->each->delete();
            $exam->delete();
        });
    }
}
