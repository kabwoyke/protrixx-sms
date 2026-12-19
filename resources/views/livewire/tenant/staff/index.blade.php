<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.staff.title') }}</h1>
            <p class="text-muted">{{ __('ui.staff.intro') }}</p>
        </div>
        @if ($canInvite)
            <a href="{{ route('staff.invite') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-lg border border-edge px-4 font-semibold">{{ __('ui.staff.invite') }}</a>
        @endif
    </div>

    <x-ui.field name="search" type="search" :label="__('ui.staff.search')" wire:model.live.debounce.300ms="search" />

    <ul class="space-y-3">
        @forelse ($memberships as $membership)
            @php($profile = $profiles->get($membership->id))
            <li wire:key="staff-{{ $membership->id }}">
                <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('staff.show', $membership->id) }}" wire:navigate class="font-semibold text-primary-700 underline">{{ $membership->user->name }}</a>
                        <p class="text-sm text-muted">{{ $profile?->job_title ?? $membership->user->roles->pluck('name')->join(', ') }}</p>
                    </div>
                    <x-ui.badge variant="neutral">{{ $profile ? __('ui.staff.types.'.$profile->employment_type->value) : __('ui.staff.no_record') }}</x-ui.badge>
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.staff.empty') }}</x-ui.card></li>
        @endforelse
    </ul>
</div>
