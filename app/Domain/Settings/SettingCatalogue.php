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

    /**
     * @return array<string, SettingDefinition>
     */
    public static function all(): array
    {
        $definitions = [
            new SettingDefinition(self::REQUIRE_TWO_FACTOR_FOR_ADMINS, 'bool', false, ['boolean'], 'security'),
            new SettingDefinition(self::DEFAULT_LOCALE, 'string', 'en', ['string', Rule::in(array_keys((array) config('protrixx.locales')))], 'general'),
            new SettingDefinition(self::ADMISSION_NUMBER_FORMAT, 'string', '{NNNN}', ['string', 'max:40', 'regex:/^(?=.*\{N{1,8}\})(?:[A-Za-z0-9\-\/]|\{YYYY\}|\{N{1,8}\})+$/'], 'learners'),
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
