<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Grading\SchemeValidator;
use App\Domain\Assessment\Models\GradingScheme;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Tunes a draft: the name, each band's wording and boundaries, rounding, how several marks combine
 * the weighting percentages and, for 8-4-4, the mean grade rule. Band codes and weighted parts
 * stay those of the template.
 */
final class SaveSchemeDraft
{
    private const DECIMAL = 'regex:/^[0-9]{1,9}(\.[0-9]{1,6})?$/';

    public function __construct(private readonly SchemeValidator $validator) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(GradingScheme $scheme, array $input): GradingScheme
    {
        Gate::authorize(PermissionCatalogue::GRADING_MANAGE);

        if ($scheme->isPublished()) {
            throw ValidationException::withMessages(['scheme' => __('ui.grading.errors.published')]);
        }

        $definition = $scheme->definition;
        /** @var list<array<string, string>> $bands */
        $bands = $definition['bands'];
        /** @var list<array<string, string>> $weighting */
        $weighting = $definition['weighting'] ?? [];

        $meanGrade = isset($definition['mean_grade']);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'mode' => ['required', Rule::in(['half_up', 'half_even', 'down', 'up'])],
            'decimals' => ['required', 'integer', 'between:0,3'],
            'aggregation' => ['required', Rule::in(['none', 'mean', 'best_n'])],
            'best_n' => ['exclude_unless:aggregation,best_n', 'required', 'integer', 'between:1,20'],
            'bands' => ['required', 'array', 'size:'.count($bands)],
            'bands.*.label' => ['required', 'string', 'max:60'],
            'bands.*.min' => ['required', 'string', self::DECIMAL],
            'bands.*.max' => ['required', 'string', self::DECIMAL],
            'bands.*.points' => ['required', 'string', self::DECIMAL],
            'weighting' => ['present', 'array', 'size:'.count($weighting)],
            'weighting.*' => ['required', 'string', self::DECIMAL],
            'compulsory' => $meanGrade ? ['present', 'array', 'max:7'] : ['exclude'],
            'compulsory.*' => ['required', 'array', 'min:1'],
            'compulsory.*.*' => ['required', Rule::in(SchemeValidator::ROLES)],
            'others' => $meanGrade ? ['required', 'integer', 'between:0,20'] : ['exclude'],
            'mean_rounding' => $meanGrade ? ['required', Rule::in(['half_up', 'half_even', 'down', 'up'])] : ['exclude'],
        ])->validate();

        foreach ($bands as $i => $band) {
            $new = $data['bands'][$i];
            $bands[$i] = ['code' => $band['code'], 'label' => trim($new['label']), 'min' => $new['min'], 'max' => $new['max'], 'points' => $new['points']];
        }

        $definition['name'] = trim((string) $data['name']);
        $definition['rounding'] = ['mode' => $data['mode'], 'decimals' => (int) $data['decimals']];
        $definition['aggregation'] = $data['aggregation'] === 'best_n'
            ? ['type' => 'best_n', 'n' => (int) $data['best_n']]
            : ['type' => $data['aggregation']];
        $definition['bands'] = $bands;
        foreach ($weighting as $i => $part) {
            $definition['weighting'][$i] = ['component' => $part['component'], 'percent' => $data['weighting'][$i]];
        }

        if ($meanGrade) {
            $definition['mean_grade'] = [
                'compulsory' => array_values(array_map(fn (array $roles): array => ['any_of' => array_values($roles)], $data['compulsory'])),
                'others' => (int) $data['others'],
                'rounding' => $data['mean_rounding'],
            ];
        }

        $errors = $this->validator->validate($definition);
        if ($errors !== []) {
            throw ValidationException::withMessages(['scheme' => array_map(fn (string $code): string => __('ui.grading.errors.'.$code), $errors)]);
        }

        $scheme->fill(['name' => $definition['name'], 'definition' => $definition])->save();

        return $scheme;
    }
}
