<?php

declare(strict_types=1);

namespace App\Domain\Learners;

use App\Domain\Learners\Models\Learner;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The learner list: search by name, admission number, UPI or KNEC number, plus filters. It always
 * starts from what the signed-in person may see. With several words, every word has to match, so
 * "Jane Otieno" does not list every Jane.
 */
final class LearnerSearch
{
    /** The filters a list and a saved view understand. */
    public const FILTERS = ['status', 'class', 'level', 'gender'];

    public const MAX_WORDS = 4;

    public function __construct(private readonly VisibleLearners $visible) {}

    /**
     * @param  array<string, string>  $filters
     * @return LengthAwarePaginator<int, Learner>
     */
    public function paginate(string $term, array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $term = mb_substr(trim($term), 0, 80);

        if ($term === '') {
            return $this->narrow(Learner::query(), '', $filters)->paginate($perPage);
        }

        // Scout hands the term to LIKE as it stands, so a typed % or _ must be made literal first.
        return Learner::search(addcslashes($term, '\\%_'))->query(fn (Builder $query) => $this->narrow($query, $term, $filters))->paginate($perPage);
    }

    /**
     * @param  Builder<Learner>  $query
     * @param  array<string, string>  $filters
     * @return Builder<Learner>
     */
    private function narrow(Builder $query, string $term, array $filters): Builder
    {
        $this->visible->constrain($query);
        $words = preg_split('/\s+/', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($words) > 1) {
            foreach (array_slice($words, 0, self::MAX_WORDS) as $word) {
                $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word);
                $query->where(fn (Builder $q) => $q->where('full_name', 'like', "%{$like}%")->orWhere('admission_no', 'like', "{$like}%"));
            }
        }

        $status = $filters['status'] ?? '';
        $gender = $filters['gender'] ?? '';
        $class = $filters['class'] ?? '';
        $level = $filters['level'] ?? '';

        return $query
            ->when($status !== '', fn (Builder $q) => $q->where('status', $status))
            ->when($gender !== '', fn (Builder $q) => $q->where('gender', $gender))
            ->when($class !== '' || $level !== '', fn (Builder $q) => $q->whereHas('enrolments', function (Builder $e) use ($class, $level): void {
                $e->where('status', 'active')
                    ->when($class !== '', fn (Builder $q) => $q->where('class_group_id', $class))
                    ->when($level !== '', fn (Builder $q) => $q->whereHas('classGroup', fn (Builder $c) => $c->where('level_id', $level)));
            }))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id');
    }
}
