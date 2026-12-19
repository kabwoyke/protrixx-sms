<?php

declare(strict_types=1);

namespace App\Domain\Settings\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Settings\Models\TenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Changes one setting for the current school. The value must pass the setting's own rules, an
 * unchanged value writes nothing, and every real change is audited with before and after.
 */
final class SetTenantSetting
{
    public function __construct(private readonly TenantSettings $settings, private readonly RecordAudit $audit) {}

    /**
     * @throws ValidationException
     * @throws \InvalidArgumentException for an unknown key
     */
    public function handle(string $key, mixed $value): void
    {
        $definition = SettingCatalogue::find($key);

        $validated = Validator::make(['value' => $definition->normalize($value)], ['value' => ['present', ...$definition->rules]])->validate();
        $new = $definition->cast($validated['value']);
        $old = $this->settings->get($key);

        if ($new === $old) {
            return;
        }

        DB::transaction(function () use ($key, $new, $old): void {
            TenantSetting::query()->updateOrCreate(['key' => $key], ['value' => $new]);
            $this->audit->handle('settings.changed', null, [$key => $old], [$key => $new]);
        });

        $this->settings->forget();
    }
}
