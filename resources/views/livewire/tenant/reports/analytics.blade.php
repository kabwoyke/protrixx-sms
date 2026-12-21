<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.analytics.title') }}</h1>
        <p class="text-muted">{{ __('ui.analytics.intro') }}</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="levelId" class="block text-sm font-semibold">{{ __('ui.analytics.level') }}</label>
            <select id="levelId" wire:model.live="levelId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                <option value="">–</option>
                @foreach ($levels as $option)<option value="{{ $option->id }}">{{ $option->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="termId" class="block text-sm font-semibold">{{ __('ui.reports.term') }}</label>
            <select id="termId" wire:model.live="termId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                <option value="">–</option>
                @foreach ($terms as $option)<option value="{{ $option->id }}">{{ $option->academicYear->year }} · {{ __('ui.assessments.term_number', ['number' => $option->number]) }}</option>@endforeach
            </select>
        </div>
    </div>

    @if ($figures === null)
        <x-ui.card>{{ __('ui.analytics.choose') }}</x-ui.card>
    @else
        <div class="flex flex-wrap items-center gap-4">
            <a href="{{ route('analytics.export', [$levelId, $termId]) }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.analytics.export') }}</a>
            @if ($figures['source'])<span class="text-sm text-muted">{{ __('ui.analytics.from_exam', ['exam' => $figures['source']]) }}</span>@endif
        </div>

        @foreach (['subjects', 'classes', 'genders', 'trend', 'teachers'] as $part)
            <div wire:key="part-{{ $part }}">
                @include('livewire.tenant.reports.bars', ['heading' => __('ui.analytics.parts.'.$part), 'rows' => $figures[$part]])
            </div>
        @endforeach

        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold">{{ __('ui.analytics.levels') }}</h2>
            @forelse ($figures['levels'] as $subject => $bands)
                <div wire:key="levels-{{ $loop->index }}">
                    <p class="font-semibold">{{ $subject }}</p>
                    <p class="flex flex-wrap gap-x-4 text-sm">@foreach ($bands as $band => $count)<span><strong>{{ $band }}</strong> {{ $count }}</span>@endforeach</p>
                </div>
            @empty
                <p class="text-muted">{{ __('ui.analytics.none') }}</p>
            @endforelse
        </x-ui.card>

        <x-ui.card class="space-y-2">
            <h2 class="text-lg font-bold">{{ __('ui.analytics.at_risk') }}</h2>
            @if ($figures['threshold'] === 0)
                <p class="text-muted">{{ __('ui.analytics.no_threshold') }}</p>
            @else
                <p class="text-sm text-muted">{{ __('ui.analytics.below', ['percent' => $figures['threshold']]) }}</p>
                <ul>
                    @forelse ($figures['at_risk'] as $learner)
                        <li class="border-t border-edge-subtle py-1">{{ $learner['name'] }} · {{ $learner['admission_no'] }} · {{ $learner['class'] }} · <strong>{{ $learner['mean'] }}</strong></li>
                    @empty
                        <li class="text-muted">{{ __('ui.analytics.nobody') }}</li>
                    @endforelse
                </ul>
            @endif
        </x-ui.card>
    @endif
</div>
