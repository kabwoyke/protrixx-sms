<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.admissions.title') }}</h1>
            <p class="text-muted">{{ __('ui.admissions.intro') }}</p>
        </div>
        <a href="{{ route('admissions.create') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-lg border border-edge px-4 font-semibold">{{ __('ui.admissions.new') }}</a>
    </div>

    <div>
        <label for="status" class="block text-sm font-semibold">{{ __('ui.admissions.status_label') }}</label>
        <select id="status" wire:model.live="status" class="mt-1.5 block rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
            <option value="">{{ __('ui.admissions.all') }}</option>
            @foreach ($statuses as $option)
                <option value="{{ $option->value }}">{{ __('ui.admissions.status.'.$option->value) }}</option>
            @endforeach
        </select>
    </div>

    <ul class="space-y-3">
        @forelse ($applications as $application)
            <li wire:key="application-{{ $application->id }}">
                <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('admissions.show', $application) }}" wire:navigate class="font-semibold text-primary-700 underline">{{ $application->fullName() }}</a>
                        <p class="text-sm text-muted">{{ $application->level->name }}, {{ $application->academicYear->year }} · {{ $application->applied_on->format('d M Y') }}</p>
                    </div>
                    <x-ui.badge variant="neutral">{{ __('ui.admissions.status.'.$application->status->value) }}</x-ui.badge>
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.admissions.empty') }}</x-ui.card></li>
        @endforelse
    </ul>

    <div>{{ $applications->links() }}</div>
</div>
