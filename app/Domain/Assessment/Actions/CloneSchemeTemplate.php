<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\SchemeTemplates;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Starts a school's own scheme as a draft copy of a template. */
final class CloneSchemeTemplate
{
    public function __construct(private readonly SchemeTemplates $templates) {}

    /**
     * @throws ValidationException
     */
    public function handle(string $templateId, string $name): GradingScheme
    {
        Gate::authorize(PermissionCatalogue::GRADING_MANAGE);

        $templates = $this->templates->all();
        $data = Validator::make(['template' => $templateId, 'name' => trim($name)], [
            'template' => ['required', Rule::in(array_keys($templates))],
            'name' => ['required', 'string', 'max:120'],
        ])->validate();

        $family = (string) Str::ulid();

        return GradingScheme::query()->create([
            'family_id' => $family,
            'version' => 1,
            'name' => $data['name'],
            'template_id' => $data['template'],
            'definition' => array_merge($templates[$data['template']], [
                'id' => strtolower($family),
                'version' => 1,
                'name' => $data['name'],
                'status' => 'draft',
                'source' => 'School scheme started from template '.$data['template'],
            ]),
        ]);
    }
}
