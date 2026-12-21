<div class="mx-auto w-full max-w-2xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.settings.title') }}</h1>
        <p class="text-muted">{{ __('ui.settings.intro') }}</p>
    </div>

    @if ($saved)
        <x-ui.alert variant="success">{{ __('ui.settings.saved') }}</x-ui.alert>
    @endif

    <form wire:submit="save" class="space-y-6" novalidate>
        <x-ui.card class="space-y-5">
            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" wire:model="requireTwoFactor" class="mt-1 size-5 shrink-0 rounded border-edge accent-primary-700">
                <span>
                    <span class="block font-medium">{{ __('ui.settings.require_two_factor') }}</span>
                    <span class="block text-sm text-muted">{{ __('ui.settings.require_two_factor_help') }}</span>
                </span>
            </label>

            <div>
                <label for="defaultLocale" class="block text-sm font-semibold">{{ __('ui.settings.default_locale') }}</label>
                <select id="defaultLocale" wire:model="defaultLocale" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5 text-base text-content focus:outline-2 focus:outline-offset-2 focus:outline-focus">
                    @foreach ($locales as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-sm text-muted">{{ __('ui.settings.default_locale_help') }}</p>
                @error('defaultLocale') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
            </div>
            <x-ui.field name="admissionNumberFormat" :label="__('ui.settings.admission_format')" :hint="__('ui.settings.admission_format_help')" wire:model="admissionNumberFormat" :error="$errors->first('admissionNumberFormat')" />
            <x-ui.field name="legacyMin" type="number" min="0" max="20" :label="__('ui.settings.legacy_min')" :hint="__('ui.settings.legacy_help')" wire:model="legacyMin" :error="$errors->first('legacyMin')" />
            <x-ui.field name="legacyMax" type="number" min="0" max="20" :label="__('ui.settings.legacy_max')" :hint="__('ui.settings.legacy_help')" wire:model="legacyMax" :error="$errors->first('legacyMax')" />
            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input type="checkbox" wire:model="ranking844" class="size-5 shrink-0 rounded border-edge accent-primary-700">
                <span class="font-medium">{{ __('ui.settings.ranking_844') }}</span>
            </label>
            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input type="checkbox" wire:model="rankingCbc" class="size-5 shrink-0 rounded border-edge accent-primary-700">
                <span class="font-medium">{{ __('ui.settings.ranking_cbc') }}</span>
            </label>
        </x-ui.card>

        <x-ui.card class="space-y-5">
            <fieldset class="space-y-3">
                <legend class="font-semibold">{{ __('ui.settings.weights') }}</legend>
                <p class="text-sm text-muted">{{ __('ui.settings.weights_help') }}</p>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($types as $type)
                        <x-ui.field wire:key="weight-{{ $type->value }}" name="weights.{{ $type->value }}" inputmode="numeric" :label="__('ui.assessments.types.'.$type->value)" wire:model="weights.{{ $type->value }}" />
                    @endforeach
                </div>
                @error('weights') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
            </fieldset>
            <x-ui.field name="atRisk" type="number" min="0" max="100" :label="__('ui.settings.at_risk')" :hint="__('ui.settings.at_risk_help')" wire:model="atRisk" :error="$errors->first('atRisk')" />
            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input type="checkbox" wire:model="feeBalance" class="size-5 shrink-0 rounded border-edge accent-primary-700">
                <span class="font-medium">{{ __('ui.settings.fee_balance') }}</span>
            </label>
            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input type="checkbox" wire:model="feeGating" class="size-5 shrink-0 rounded border-edge accent-primary-700">
                <span class="font-medium">{{ __('ui.settings.fee_gating') }}</span>
            </label>
        </x-ui.card>

        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('ui.save') }}</x-ui.button>
    </form>
</div>
