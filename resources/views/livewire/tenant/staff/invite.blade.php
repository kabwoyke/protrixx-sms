<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.staff.invite') }}</h1>
        <p class="text-muted">{{ __('ui.staff.invite_hint') }}</p>
    </div>

    <x-ui.card>
        <form wire:submit="invite" class="grid gap-4 sm:grid-cols-2" novalidate>
            <x-ui.field name="name" :label="__('ui.staff.name')" wire:model="name" :error="$errors->first('name')" />
            <x-ui.field name="email" type="email" :label="__('ui.learners.email')" wire:model="email" :error="$errors->first('email')" />
            <x-ui.field name="phone" type="tel" :label="__('ui.learners.phone')" :hint="__('ui.learners.phone_hint')" wire:model="phone" :error="$errors->first('phone')" />
            @include('livewire.tenant.staff.profile-fields')

            <fieldset class="space-y-2 sm:col-span-2">
                <legend class="text-sm font-semibold">{{ __('ui.staff.roles') }}</legend>
                @foreach ($roles as $role)
                    <label class="mr-4 inline-flex items-center gap-2"><input type="checkbox" value="{{ $role->id }}" wire:model="roleIds" class="size-5 rounded border-edge accent-primary-700"> {{ $role->name }}</label>
                @endforeach
                @error('roleIds') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
            </fieldset>

            <div class="flex gap-3 sm:col-span-2">
                <x-ui.button type="submit" wire:loading.attr="disabled">{{ __('ui.staff.send') }}</x-ui.button>
                <a href="{{ route('staff.index') }}" wire:navigate class="inline-flex min-h-11 items-center px-3 font-semibold text-primary-700 underline">{{ __('ui.cancel') }}</a>
            </div>
        </form>
    </x-ui.card>
</div>
