<?php

declare(strict_types=1);

namespace App\Domain\Settings;

use App\Domain\Reports\ReportWeights;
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

    /** Whether results show positions, by curriculum. The CBC one is read by reports (Phase 5). */
    public const RANKING_844 = 'academics.ranking_844';

    public const RANKING_CBC = 'academics.ranking_cbc';

    /** Days of the week with lessons, counting from Monday. */
    /** "mid_term:40,end_term:60"; see Reports\ReportWeights. */
    public const REPORT_CBC_WEIGHTS = 'reports.cbc_weights';

    /** Both stored only until fees exist. */
    public const REPORT_FEE_BALANCE = 'reports.show_fee_balance';

    public const REPORT_FEE_GATING = 'reports.fee_clearance_gating';

    /** Below this mean percentage a learner is flagged; 0 flags no one. */
    public const AT_RISK_PERCENT = 'analytics.at_risk_percent';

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
            new SettingDefinition(self::RANKING_844, 'bool', true, ['boolean'], 'academics'),
            new SettingDefinition(self::RANKING_CBC, 'bool', false, ['boolean'], 'academics'),
            new SettingDefinition(self::REPORT_CBC_WEIGHTS, 'string', '', ['string', 'max:120', function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && $value !== '' && ReportWeights::parse($value) === []) {
                    $fail(__('ui.settings.weights_total'));
                }
            }], 'reports'),
            new SettingDefinition(self::REPORT_FEE_BALANCE, 'bool', false, ['boolean'], 'reports'),
            new SettingDefinition(self::REPORT_FEE_GATING, 'bool', false, ['boolean'], 'reports'),
            new SettingDefinition(self::AT_RISK_PERCENT, 'int', 0, ['integer', 'min:0', 'max:100'], 'reports'),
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
