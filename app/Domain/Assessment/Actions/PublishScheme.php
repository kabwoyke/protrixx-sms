<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Grading\SchemeValidator;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\SchemeTemplates;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Freezes a draft so assessments can use it. Placeholder boundaries must have been replaced, and
 * values the template could not verify must be confirmed by the person publishing.
 */
final class PublishScheme
{
    public function __construct(private readonly SchemeTemplates $templates, private readonly SchemeValidator $validator) {}

    /**
     * @throws ValidationException
     */
    public function handle(GradingScheme $scheme, bool $confirmed): GradingScheme
    {
        Gate::authorize(PermissionCatalogue::GRADING_MANAGE);

        $definition = $scheme->definition;
        $error = match (true) {
            $scheme->isPublished() => 'published',
            $this->validator->validate($definition) !== [] => 'invalid_structure',
            $this->templates->isUnchangedPlaceholder($scheme->template_id, $definition) => 'placeholder',
            ($definition['verify'] ?? []) !== [] && ! $confirmed => 'confirm',
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['scheme' => __('ui.grading.errors.'.$error)]);
        }

        $user = Auth::user();
        $scheme->fill([
            'definition' => ['status' => 'published'] + $definition,
            'published_at' => now(),
            'published_by_user_id' => $user instanceof User ? $user->id : null,
        ])->save();

        return $scheme;
    }
}
