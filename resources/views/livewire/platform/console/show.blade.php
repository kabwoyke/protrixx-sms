<div class="space-y-6">
    <div class="space-y-1">
        <a href="{{ route('console.dashboard') }}" wire:navigate class="text-sm font-medium text-link underline underline-offset-2">{{ __('ui.console.school.back') }}</a>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold">{{ $school->name }}</h1>
            <x-ui.badge :variant="$school->isActive() ? 'success' : 'neutral'">{{ __('ui.console.status.'.$school->status->value) }}</x-ui.badge>
        </div>
        <p class="text-muted">{{ $host }}</p>
    </div>

    <x-ui.card class="space-y-4">
        <h2 class="text-lg font-semibold">{{ __('ui.console.school.status') }}</h2>
        @if ($school->isActive())
            <form wire:submit="suspend" class="space-y-3" novalidate>
                <x-ui.field name="suspendReason" :label="__('ui.console.school.suspend_reason')" :hint="__('ui.console.school.suspend_hint')" :error="$errors->first('reason')" wire:model="suspendReason" maxlength="300" />
                <x-ui.button type="submit" variant="secondary" wire:confirm="{{ __('ui.console.school.confirm_suspend') }}">{{ __('ui.console.school.suspend') }}</x-ui.button>
            </form>
        @else
            <p class="text-sm text-muted">{{ __('ui.console.school.suspended_since', ['when' => $school->suspended_at ? \App\Support\Time\Clock::format($school->suspended_at) : '—']) }}</p>
            <x-ui.button wire:click="reactivate">{{ __('ui.console.school.reactivate') }}</x-ui.button>
        @endif
    </x-ui.card>

    <x-ui.card class="space-y-4">
        <h2 class="text-lg font-semibold">{{ __('ui.console.school.features') }}</h2>
        <ul class="space-y-3">
            @foreach ($features as $flag => $enabled)
                <li wire:key="flag-{{ $flag }}" class="flex items-start justify-between gap-4">
                    <span>
                        <span class="block font-medium">{{ __('ui.console.features.'.$flag.'.label') }}</span>
                        <span class="block text-sm text-muted">{{ __('ui.console.features.'.$flag.'.help') }}</span>
                    </span>
                    <x-ui.button variant="secondary" wire:click="setFeature('{{ $flag }}', {{ $enabled ? 'false' : 'true' }})" aria-pressed="{{ $enabled ? 'true' : 'false' }}">
                        {{ $enabled ? __('ui.console.school.feature_on') : __('ui.console.school.feature_off') }}
                    </x-ui.button>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <x-ui.card class="space-y-4">
        <div class="space-y-1">
            <h2 class="text-lg font-semibold">{{ __('ui.console.school.members') }}</h2>
            <p class="text-sm text-muted">{{ __('ui.console.impersonate.intro') }}</p>
        </div>

        @if ($members === [])
            <p class="text-muted">{{ __('ui.console.school.no_members') }}</p>
        @else
            <ul class="divide-y divide-edge-subtle">
                @foreach ($members as $member)
                    <li wire:key="member-{{ $member['id'] }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span>
                            <span class="block font-medium">{{ $member['name'] }}</span>
                            <span class="block text-sm text-muted">{{ $member['email'] }}@if ($member['status'] !== 'active') · {{ __('ui.members.suspended') }}@endif</span>
                        </span>
                        @if ($school->isActive() && $member['status'] === 'active')
                            <x-ui.button variant="secondary" wire:click="chooseUser('{{ $member['id'] }}')">{{ __('ui.console.impersonate.action') }}</x-ui.button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($impersonating)
            <form wire:submit="startImpersonation" class="space-y-3 rounded-lg border border-danger p-4" novalidate>
                <p class="text-sm font-semibold">{{ __('ui.console.impersonate.warning') }}</p>
                <x-ui.field name="impersonateReason" :label="__('ui.console.impersonate.reason')" :hint="__('ui.console.impersonate.reason_hint')" :error="$errors->first('reason') ?: $errors->first('user')" wire:model="impersonateReason" maxlength="300" required />
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="startImpersonation">{{ __('ui.console.impersonate.start') }}</x-ui.button>
            </form>
        @endif
    </x-ui.card>
</div>
