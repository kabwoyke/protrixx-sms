<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Learners\LearnerSearch;
use App\Domain\Learners\Models\SavedView;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Saves the signed-in person's current filters under a name; the same name replaces them. */
final class SaveView
{
    public const CONTEXT = 'learners';

    public const MAX_PER_PERSON = 20;

    /**
     * @param  array<string, string>  $filters
     *
     * @throws ValidationException
     */
    public function handle(string $name, array $filters): SavedView
    {
        $name = trim($name);
        Validator::make(['name' => $name], ['name' => ['required', 'string', 'max:60']])->validate();
        $filters = array_filter(array_intersect_key($filters, array_flip(['search', ...LearnerSearch::FILTERS])), fn (string $v): bool => $v !== '');

        $mine = SavedView::query()->where('user_id', Auth::id())->where('context', self::CONTEXT);

        if (! (clone $mine)->where('name', $name)->exists() && (clone $mine)->count() >= self::MAX_PER_PERSON) {
            throw ValidationException::withMessages(['name' => __('ui.learners.too_many_views')]);
        }

        return SavedView::query()->updateOrCreate(['user_id' => Auth::id(), 'context' => self::CONTEXT, 'name' => $name], ['filters' => $filters]);
    }
}
