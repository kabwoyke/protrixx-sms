<div class="mx-auto w-full max-w-3xl space-y-6">
    <h1 class="text-2xl font-bold">{{ $roleId === null ? __('ui.roles.new') : __('ui.roles.edit') }}</h1>

    <form wire:submit="save" class="space-y-6" novalidate>
        <x-ui.card class="space-y-5">
            <x-ui.field name="name" :label="__('ui.roles.name')" :error="$errors->first('name')" wire:model="name" maxlength="60" autofocus required />
        </x-ui.card>

        @foreach ($groups as $group => $abilities)
            <x-ui.card wire:key="group-{{ $group }}" class="space-y-3">
                <fieldset>
                    <legend class="text-lg font-semibold">{{ __('ui.roles.groups.'.$group) }}</legend>
                    <div class="mt-3 space-y-3">
                        @foreach ($abilities as $ability)
                            <label wire:key="ability-{{ $ability }}" class="flex cursor-pointer items-start gap-3">
                                <input type="checkbox" value="{{ $ability }}" wire:model="permissions" class="mt-1 size-5 shrink-0 rounded border-edge accent-primary-700">
                                <span>
                                    <span class="block font-medium">{{ __('ui.abilities.'.$ability.'.label') }}</span>
                                    <span class="block text-sm text-muted">{{ __('ui.abilities.'.$ability.'.help') }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </x-ui.card>
        @endforeach

        @error('permissions')
            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
        @enderror

        <div class="flex gap-3">
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('ui.save') }}</x-ui.button>
            <x-ui.button variant="secondary" :href="route('roles.index')" wire:navigate>{{ __('ui.cancel') }}</x-ui.button>
        </div>
    </form>
</div>
