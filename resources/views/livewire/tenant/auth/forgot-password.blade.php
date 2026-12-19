<div class="mx-auto w-full max-w-md py-4 sm:py-10">
    <x-ui.card class="space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.forgot.title') }}</h1>
            <p class="text-muted">{{ __('ui.forgot.intro') }}</p>
        </div>

        @if ($sent === '')
            <form wire:submit="send" class="space-y-5" novalidate>
                <x-ui.field name="identifier" :label="__('ui.auth.identifier')" :error="$errors->first('identifier')"
                            wire:model="identifier" autocomplete="username" inputmode="email" autofocus required />
                <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="send">{{ __('ui.forgot.send') }}</x-ui.button>
            </form>
        @elseif ($sent === 'email')
            <x-ui.alert variant="success">{{ __('ui.forgot.sent_email') }}</x-ui.alert>
        @else
            <x-ui.alert variant="success">{{ __('ui.forgot.sent_phone') }}</x-ui.alert>

            <form wire:submit="resetWithCode" class="space-y-5" novalidate>
                <x-ui.field name="code" :label="__('ui.forgot.code')" :error="$errors->first('code')" wire:model="code"
                            autocomplete="one-time-code" inputmode="numeric" autofocus required />
                <x-ui.field name="password" type="password" :label="__('ui.forgot.new_password')"
                            :hint="__('ui.forgot.password_rules', ['min' => \App\Domain\Identity\Support\PasswordRules::MIN_LENGTH])"
                            :error="$errors->first('password')" wire:model="password" autocomplete="new-password" required />
                <x-ui.field name="password_confirmation" type="password" :label="__('ui.forgot.confirm')"
                            wire:model="password_confirmation" autocomplete="new-password" required />
                <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="resetWithCode">{{ __('ui.forgot.reset') }}</x-ui.button>
            </form>
        @endif

        <p class="text-center text-sm">
            <a href="{{ route('login') }}" wire:navigate class="font-medium text-link underline underline-offset-2">{{ __('ui.forgot.back') }}</a>
        </p>
    </x-ui.card>
</div>
