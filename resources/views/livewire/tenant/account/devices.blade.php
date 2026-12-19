<div class="mx-auto w-full max-w-2xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.account.devices.title') }}</h1>
        <p class="text-muted">{{ __('ui.account.devices.intro') }}</p>
    </div>

    <ul class="space-y-3">
        @foreach ($devices as $device)
            <li wire:key="device-{{ $device['handle'] }}">
                <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2 font-semibold">
                            {{ $device['label'] }}
                            @if ($device['current'])
                                <x-ui.badge>{{ __('ui.account.devices.current') }}</x-ui.badge>
                            @endif
                        </p>
                        <p class="text-sm text-muted">
                            {{ __('ui.account.devices.last_active', ['time' => $device['last_active']->diffForHumans()]) }}
                            @if ($device['ip']) · {{ $device['ip'] }} @endif
                        </p>
                    </div>
                    @unless ($device['current'])
                        <x-ui.button variant="secondary" wire:click="revoke('{{ $device['handle'] }}')" wire:confirm="{{ __('ui.account.devices.confirm') }}">
                            {{ __('ui.account.devices.sign_out') }}
                        </x-ui.button>
                    @endunless
                </x-ui.card>
            </li>
        @endforeach
    </ul>

    @if ($devices->count() > 1)
        <x-ui.button variant="secondary" wire:click="revokeOthers" wire:confirm="{{ __('ui.account.devices.confirm_all') }}">
            {{ __('ui.account.devices.sign_out_others') }}
        </x-ui.button>
    @else
        <p class="text-sm text-muted">{{ __('ui.account.devices.none_other') }}</p>
    @endif
</div>
