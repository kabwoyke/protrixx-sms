<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Assessment\Models\LearnerComment;
use App\Domain\Assessment\Models\LearnerRating;
use App\Domain\Assessment\RatingFramework;
use App\Domain\Assessment\Roster;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\School\Models\Term;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** One learner's ratings and comment for a term. A blank rating or comment removes it. */
final class SaveLearnerRatings
{
    public function __construct(private readonly Roster $roster, private readonly RatingFramework $framework) {}

    /** @param  array<string, string|null>  $ratings  item code => rating code */
    public function handle(ClassGroup $class, Term $term, string $learnerId, array $ratings, string $comment): void
    {
        // Roster::inClass refuses a class this person may not rate.
        if ($term->academic_year_id !== $class->academic_year_id || ! in_array($learnerId, array_column($this->roster->inClass($class, $term), 'id'), true)) {
            throw ValidationException::withMessages(['learner' => __('ui.ratings.not_in_class')]);
        }

        $areas = $this->framework->codes();
        $ratings = array_map(fn (?string $value): string => (string) $value, $ratings);
        if (array_diff_key($ratings, $areas) !== []) {
            throw ValidationException::withMessages(['ratings' => __('ui.ratings.unknown_item')]);
        }

        $data = Validator::make(['ratings' => $ratings, 'comment' => trim($comment)], [
            'ratings.*' => ['nullable', Rule::in(array_keys($this->framework->scale()))],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [], ['comment' => __('ui.ratings.comment')])->validate();

        DB::transaction(function () use ($class, $term, $learnerId, $ratings, $data, $areas): void {
            $key = ['learner_id' => $learnerId, 'term_id' => $term->id];
            $who = ['class_group_id' => $class->id, 'entered_by_user_id' => Auth::id()];

            $existing = LearnerRating::query()->where($key)->lockForUpdate()->get()->keyBy('item_code');
            foreach ($ratings as $code => $rating) {
                $row = $existing->get($code);
                if ($rating === '') {
                    $row?->delete();
                } elseif ($row === null || $row->rating !== $rating) {
                    ($row ?? new LearnerRating($key + ['item_code' => $code]))
                        ->fill($who + ['area' => $areas[$code], 'rating' => $rating, 'framework_version' => $this->framework->version()])->save();
                }
            }

            $current = LearnerComment::query()->where($key)->lockForUpdate()->first();
            $body = (string) ($data['comment'] ?? '');
            if ($body === '') {
                $current?->delete();
            } elseif ($current?->body !== $body) {
                ($current ?? new LearnerComment($key))->fill($who + ['body' => $body])->save();
            }
        });
    }
}
