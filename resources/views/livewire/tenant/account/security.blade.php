<div class="mx-auto w-full max-w-2xl space-y-8">
    <h1 class="text-2xl font-bold">{{ __('ui.account.security.title') }}</h1>

    @if (session('status'))
        <x-ui.alert variant="danger">{{ session('status') }}</x-ui.alert>
    @endif

    <x-ui.card class="space-y-5">
        <h2 class="text-lg font-semibold">{{ __('ui.account.security.password_title') }}</h2>

        @if ($passwordChanged)
            <x-ui.alert variant="success">{{ __('ui.account.security.password_changed') }}</x-ui.alert>
        @endif

        <form wire:submit="changePassword" class="space-y-5" novalidate>
            <x-ui.field name="current_password" type="password" :label="__('ui.account.security.current_password')"
                        :error="$errors->first('current_password')" wire:model="current_password" autocomplete="current-password" required />
            <x-ui.field name="password" type="password" :label="__('ui.forgot.new_password')"
                        :hint="__('ui.forgot.password_rules', ['min' => \App\Domain\Identity\Support\PasswordRules::MIN_LENGTH])"
                        :error="$errors->first('password')" wire:model="password" autocomplete="new-password" required />
            <x-ui.field name="password_confirmation" type="password" :label="__('ui.forgot.confirm')"
                        wire:model="password_confirmation" autocomplete="new-password" required />
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="changePassword">{{ __('ui.account.security.change_password') }}</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">{{ __('ui.account.security.two_factor_title') }}</h2>
            @if ($twoFactorEnabled)
                <x-ui.badge>{{ __('ui.account.security.on') }}</x-ui.badge>
            @else
                <x-ui.badge variant="neutral">{{ __('ui.account.security.off') }}</x-ui.badge>
            @endif
        </div>
        <p class="text-muted">{{ __('ui.account.security.two_factor_intro') }}</p>

        @if (count($recoveryCodes) > 0)
            <x-ui.alert variant="success">{{ __('ui.account.security.recovery_intro') }}</x-ui.alert>
            <ul class="grid grid-cols-2 gap-2 font-mono text-base">
                @foreach ($recoveryCodes as $recovery)
                    <li wire:key="recovery-{{ $loop->index }}" class="rounded-lg bg-surface-muted px-3 py-2">{{ $recovery }}</li>
                @endforeach
            </ul>
            <x-ui.button wire:click="acknowledgeRecoveryCodes">{{ __('ui.account.security.saved_codes') }}</x-ui.button>
        @elseif ($twoFactorEnabled)
            <form wire:submit="disableTwoFactor" class="space-y-5" novalidate>
                <x-ui.field name="confirm_password" type="password" :label="__('ui.account.security.current_password')"
                            :error="$errors->first('confirm_password')" wire:model="confirm_password" autocomplete="current-password" required />
                <x-ui.field name="code" :label="__('ui.auth.code_label')" :hint="__('ui.auth.code_hint')"
                            :error="$errors->first('code')" wire:model="code" autocomplete="one-time-code" required />
                <x-ui.button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="disableTwoFactor">{{ __('ui.account.security.turn_off') }}</x-ui.button>
            </form>
        @elseif ($qrSvg !== null)
            <p>{{ __('ui.account.security.scan') }}</p>
            <div class="inline-block rounded-xl bg-white p-3" role="img" aria-label="{{ __('ui.account.security.qr_label') }}">{!! $qrSvg !!}</div>
            <p class="text-sm text-muted">{{ __('ui.account.security.cant_scan') }} <span class="select-all break-all font-mono text-content">{{ $secret }}</span></p>
            <form wire:submit="confirmTwoFactor" class="space-y-5" novalidate>
                <x-ui.field name="code" :label="__('ui.auth.code_label')" :error="$errors->first('code')" wire:model="code"
                            autocomplete="one-time-code" inputmode="numeric" required />
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="confirmTwoFactor">{{ __('ui.account.security.turn_on') }}</x-ui.button>
            </form>
        @else
            <x-ui.button wire:click="startTwoFactor">{{ __('ui.account.security.set_up') }}</x-ui.button>
        @endif
    </x-ui.card>
</div>
