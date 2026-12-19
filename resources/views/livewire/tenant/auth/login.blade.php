<div class="mx-auto w-full max-w-md py-4 sm:py-10">
    <x-ui.card class="space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.auth.title') }}</h1>
            <p class="text-muted">{{ \App\Domain\Platform\Models\Tenant::current()->name }}</p>
        </div>

        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if (! $awaitingCode)
            <form wire:submit="submit" class="space-y-5" novalidate>
                <x-ui.field name="identifier" :label="__('ui.auth.identifier')" :hint="__('ui.auth.identifier_hint')"
                            :error="$errors->first('identifier')" wire:model="identifier"
                            autocomplete="username" inputmode="email" autofocus required />
                <x-ui.field name="password" type="password" :label="__('ui.auth.password')"
                            :error="$errors->first('password')" wire:model="password"
                            autocomplete="current-password" required />

                <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">{{ __('ui.auth.submit') }}</span>
                    <span wire:loading wire:target="submit">{{ __('ui.loading') }}</span>
                </x-ui.button>

                <p class="text-center text-sm">
                    <a href="{{ route('password.request') }}" wire:navigate class="font-medium text-link underline underline-offset-2">{{ __('ui.auth.forgot') }}</a>
                </p>
            </form>
        @else
            <form wire:submit="verifyCode" class="space-y-5" novalidate>
                <div class="space-y-1">
                    <h2 class="text-lg font-semibold">{{ __('ui.auth.code_title') }}</h2>
                    <p class="text-sm text-muted">{{ __('ui.auth.code_hint') }}</p>
                </div>
                <x-ui.field name="code" :label="__('ui.auth.code_label')" :error="$errors->first('code')"
                            wire:model="code" autocomplete="one-time-code" inputmode="text" autofocus required />

                <div class="flex gap-3">
                    <x-ui.button type="submit" class="flex-1" wire:loading.attr="disabled" wire:target="verifyCode">{{ __('ui.auth.verify') }}</x-ui.button>
                    <x-ui.button type="button" variant="secondary" wire:click="cancel">{{ __('ui.cancel') }}</x-ui.button>
                </div>
            </form>
        @endif
    </x-ui.card>
</div>
