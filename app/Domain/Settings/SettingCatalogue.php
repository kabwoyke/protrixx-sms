<?php

declare(strict_types=1);

namespace App\Domain\Settings;

use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Every per-school setting the product knows. A module adds its settings here in the change that
 * introduces them. Defaults are data: nothing else in the code may hardcode them.
 */
final class SettingCatalogue
{
    public const REQUIRE_TWO_FACTOR_FOR_ADMINS = 'security.require_two_factor_for_admins';

    public const DEFAULT_LOCALE = 'ui.default_locale';

    public const ADMISSION_NUMBER_FORMAT = 'learners.admission_number_format';

    /** Form 3 and 4 subject choice limits. Zero means no limit. */
    public const LEGACY_SUBJECTS_MIN = 'academics.legacy_subjects_min';

    public const LEGACY_SUBJECTS_MAX = 'academics.legacy_subjects_max';

    /** Days of the week with lessons, counting from Monday. */
    public const TIMETABLE_DAYS = 'academics.timetable_days';

    /**
     * @return array<string, SettingDefinition>
     */
    public static function all(): array
    {
        $definitions = [
            new SettingDefinition(self::REQUIRE_TWO_FACTOR_FOR_ADMINS, 'bool', false, ['boolean'], 'security'),
            new SettingDefinition(self::DEFAULT_LOCALE, 'string', 'en', ['string', Rule::in(array_keys((array) config('protrixx.locales')))], 'general'),
            new SettingDefinition(self::ADMISSION_NUMBER_FORMAT, 'string', '{NNNN}', ['string', 'max:40', 'regex:/^(?=.*\{N{1,8}\})(?:[A-Za-z0-9\-\/]|\{YYYY\}|\{N{1,8}\})+$/'], 'learners'),
            new SettingDefinition(self::LEGACY_SUBJECTS_MIN, 'int', 0, ['integer', 'min:0', 'max:20'], 'academics'),
            new SettingDefinition(self::LEGACY_SUBJECTS_MAX, 'int', 0, ['integer', 'min:0', 'max:20'], 'academics'),
            new SettingDefinition(self::TIMETABLE_DAYS, 'int', 5, ['integer', 'min:1', 'max:7'], 'academics'),
        ];

        $byKey = [];
        foreach ($definitions as $definition) {
            $byKey[$definition->key] = $definition;
        }

        return $byKey;
    }

    public static function find(string $key): SettingDefinition
    {
        return self::all()[$key] ?? throw new InvalidArgumentException("Unknown setting [{$key}].");
    }
}
