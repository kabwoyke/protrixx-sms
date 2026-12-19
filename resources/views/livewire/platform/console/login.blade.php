<div class="mx-auto w-full max-w-md py-4 sm:py-10">
    <x-ui.card class="space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.console.login.title') }}</h1>
            <p class="text-muted">{{ __('ui.console.login.intro') }}</p>
        </div>

        <form wire:submit="submit" class="space-y-5" novalidate>
            <x-ui.field name="email" type="email" :label="__('ui.console.login.email')" :error="$errors->first('email')" wire:model="email" autocomplete="username" autofocus required />
            <x-ui.field name="password" type="password" :label="__('ui.auth.password')" :error="$errors->first('password')" wire:model="password" autocomplete="current-password" required />
            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">{{ __('ui.auth.submit') }}</span>
                <span wire:loading wire:target="submit">{{ __('ui.loading') }}</span>
            </x-ui.button>
        </form>
    </x-ui.card>
</div>
