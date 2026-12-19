<div class="mx-auto w-full max-w-md py-4 sm:py-10">
    <x-ui.card class="space-y-6">
        <h1 class="text-2xl font-bold">{{ __('ui.forgot.title') }}</h1>

        <form wire:submit="save" class="space-y-5" novalidate>
            <x-ui.field name="email" type="email" :label="__('ui.forgot.email')" :error="$errors->first('email')"
                        wire:model="email" autocomplete="username" required />
            <x-ui.field name="password" type="password" :label="__('ui.forgot.new_password')"
                        :hint="__('ui.forgot.password_rules', ['min' => \App\Domain\Identity\Support\PasswordRules::MIN_LENGTH])"
                        :error="$errors->first('password')" wire:model="password" autocomplete="new-password" autofocus required />
            <x-ui.field name="password_confirmation" type="password" :label="__('ui.forgot.confirm')"
                        wire:model="password_confirmation" autocomplete="new-password" required />
            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="save">{{ __('ui.forgot.reset') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
