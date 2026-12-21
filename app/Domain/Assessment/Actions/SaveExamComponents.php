<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\ExamKind;
use App\Domain\Assessment\Grading\ScaledDecimal;
use App\Domain\Assessment\Models\Exam;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Which exams of the same form and year a combined exam weights, and by how much. */
final class SaveExamComponents
{
    /**
     * @param  array<string, string>  $percents  exam id => percentage; blank leaves the exam out
     *
     * @throws ValidationException
     */
    public function handle(Exam $exam, array $percents): void
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        $exam = Exam::query()->with('term')->whereKey($exam->id)->firstOrFail();
        if ($exam->kind !== ExamKind::Combined) {
            throw ValidationException::withMessages(['components' => __('ui.exams.errors.not_combined')]);
        }

        $percents = array_filter(array_map(fn (mixed $p): string => trim((string) $p), $percents), fn (string $p): bool => $p !== '');
        $allowed = $this->candidates($exam)->pluck('id')->all();

        Validator::make(['ids' => array_keys($percents), 'percents' => array_values($percents)], [
            'ids' => ['required', 'array', 'min:1', 'max:6'],
            'ids.*' => [Rule::in($allowed)],
            'percents.*' => ['regex:/^[0-9]{1,3}(\.[0-9]{1,6})?$/'],
        ], ['ids.required' => __('ui.exams.errors.weights'), 'percents.*.regex' => __('ui.exams.errors.weights')])->validate();

        $scaled = array_map(fn (string $p): int => (int) ScaledDecimal::parse($p), array_values($percents));
        if (in_array(0, $scaled, true) || array_sum($scaled) !== 100 * ScaledDecimal::FACTOR) {
            throw ValidationException::withMessages(['components' => __('ui.exams.errors.weights')]);
        }

        // In exam order, so "the last component" means the latest one.
        $components = [];
        foreach ($allowed as $id) {
            if (isset($percents[$id])) {
                $components[] = ['exam_id' => $id, 'percent' => $percents[$id]];
            }
        }

        $exam->fill(['components' => $components])->save();
    }

    /**
     * Ordinary exams of the same form in the same year, oldest first.
     *
     * @return Collection<int, Exam>
     */
    public function candidates(Exam $exam): Collection
    {
        return Exam::query()->with('term')->where('level_id', $exam->level_id)->where('kind', '!=', ExamKind::Combined->value)->orderBy('created_at')->orderBy('id')->get()
            ->filter(fn (Exam $e): bool => $e->term->academic_year_id === $exam->term->academic_year_id)
            ->sortBy(fn (Exam $e): int => $e->term->number)->values();
    }
}
