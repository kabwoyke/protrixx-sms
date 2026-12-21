<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Settings;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Reports\ReportWeights;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public bool $requireTwoFactor = false;

    public string $defaultLocale = 'en';

    public string $admissionNumberFormat = '{NNNN}';

    public string $legacyMin = '0';

    public string $legacyMax = '0';

    public bool $ranking844 = true;

    public bool $rankingCbc = false;

    /** @var array<string, string> assessment type => percent */
    public array $weights = [];

    public bool $feeBalance = false;

    public bool $feeGating = false;

    public string $atRisk = '0';

    public bool $saved = false;

    public function mount(TenantSettings $settings): void
    {
        $this->authorizeManage();

        $this->requireTwoFactor = $settings->bool(SettingCatalogue::REQUIRE_TWO_FACTOR_FOR_ADMINS);
        $this->defaultLocale = (string) $settings->get(SettingCatalogue::DEFAULT_LOCALE);
        $this->admissionNumberFormat = (string) $settings->get(SettingCatalogue::ADMISSION_NUMBER_FORMAT);
        $this->legacyMin = (string) $settings->get(SettingCatalogue::LEGACY_SUBJECTS_MIN);
        $this->legacyMax = (string) $settings->get(SettingCatalogue::LEGACY_SUBJECTS_MAX);
        $this->ranking844 = $settings->bool(SettingCatalogue::RANKING_844);
        $this->rankingCbc = $settings->bool(SettingCatalogue::RANKING_CBC);
        $chosen = ReportWeights::parse((string) $settings->get(SettingCatalogue::REPORT_CBC_WEIGHTS));
        foreach (ReportWeights::TYPES as $type) {
            $this->weights[$type->value] = (string) ($chosen[$type->value] ?? '');
        }
        $this->feeBalance = $settings->bool(SettingCatalogue::REPORT_FEE_BALANCE);
        $this->feeGating = $settings->bool(SettingCatalogue::REPORT_FEE_GATING);
        $this->atRisk = (string) $settings->get(SettingCatalogue::AT_RISK_PERCENT);
    }

    public function save(SetTenantSetting $set): void
    {
        $this->authorizeManage();

        $this->saved = false;

        $fields = [
            SettingCatalogue::REQUIRE_TWO_FACTOR_FOR_ADMINS => ['requireTwoFactor', $this->requireTwoFactor],
            SettingCatalogue::DEFAULT_LOCALE => ['defaultLocale', $this->defaultLocale],
            SettingCatalogue::ADMISSION_NUMBER_FORMAT => ['admissionNumberFormat', $this->admissionNumberFormat],
            SettingCatalogue::LEGACY_SUBJECTS_MIN => ['legacyMin', $this->legacyMin],
            SettingCatalogue::LEGACY_SUBJECTS_MAX => ['legacyMax', $this->legacyMax],
            SettingCatalogue::RANKING_844 => ['ranking844', $this->ranking844],
            SettingCatalogue::RANKING_CBC => ['rankingCbc', $this->rankingCbc],
            SettingCatalogue::REPORT_CBC_WEIGHTS => ['weights', ReportWeights::format($this->weights)],
            SettingCatalogue::REPORT_FEE_BALANCE => ['feeBalance', $this->feeBalance],
            SettingCatalogue::REPORT_FEE_GATING => ['feeGating', $this->feeGating],
            SettingCatalogue::AT_RISK_PERCENT => ['atRisk', $this->atRisk],
        ];

        foreach ($fields as $key => [$property, $value]) {
            try {
                $set->handle($key, $value);
            } catch (ValidationException $e) {
                $this->addError($property, (string) ($e->validator->errors()->first() ?: __('validation.in', ['attribute' => $property])));

                return;
            }
        }

        $this->saved = true;
    }

    public function render(): View
    {
        return view('livewire.tenant.settings.index', ['locales' => (array) config('protrixx.locales'), 'types' => ReportWeights::TYPES])->title(__('ui.settings.title'));
    }

    private function authorizeManage(): void
    {
        abort_unless(Gate::allows(PermissionCatalogue::SETTINGS_MANAGE), 403);
    }
}
