<div class="mx-auto w-full max-w-md py-4 sm:py-10">
    <x-ui.card class="space-y-6">
        @if ($recoveryCodes !== [])
            <div class="space-y-1">
                <h1 class="text-2xl font-bold">{{ __('ui.console.two_factor.saved_title') }}</h1>
                <p class="text-muted">{{ __('ui.console.two_factor.saved_intro') }}</p>
            </div>
            <ul class="grid grid-cols-2 gap-2 font-mono text-sm">
                @foreach ($recoveryCodes as $recovery)
                    <li wire:key="rc-{{ $loop->index }}" class="rounded-lg border border-edge bg-surface-muted px-3 py-2">{{ $recovery }}</li>
                @endforeach
            </ul>
            <x-ui.button class="w-full" wire:click="continue">{{ __('ui.console.two_factor.saved_continue') }}</x-ui.button>
        @else
            <div class="space-y-1">
                <h1 class="text-2xl font-bold">{{ $enrolling ? __('ui.console.two_factor.setup_title') : __('ui.console.two_factor.title') }}</h1>
                <p class="text-muted">{{ $enrolling ? __('ui.console.two_factor.setup_intro') : __('ui.console.two_factor.intro') }}</p>
            </div>

            @if ($enrolment)
                <div class="flex flex-col items-center gap-3">
                    <div class="rounded-lg border border-edge bg-white p-2" role="img" aria-label="{{ __('ui.account.security.qr_label') }}">{!! $enrolment['qr_svg'] !!}</div>
                    <p class="text-sm text-muted">{{ __('ui.console.two_factor.manual_key') }} <code class="break-all font-mono text-content">{{ $enrolment['secret'] }}</code></p>
                </div>
            @endif

            <form wire:submit="verify" class="space-y-5" novalidate>
                <x-ui.field name="code" :label="__('ui.auth.code_label')" :hint="$enrolling ? null : __('ui.auth.code_hint')" :error="$errors->first('code')" wire:model="code" autocomplete="one-time-code" inputmode="text" autofocus required />
                <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="verify">{{ __('ui.auth.verify') }}</x-ui.button>
            </form>
        @endif
    </x-ui.card>
</div>
