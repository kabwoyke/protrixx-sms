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
        </x-ui.card>

        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('ui.save') }}</x-ui.button>
    </form>
</div>
