<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="space-y-1">
        <a href="{{ route('assessments.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.assessments.title') }}</a>
        <h1 class="text-2xl font-bold">{{ __('ui.ratings.title') }}</h1>
        <p class="text-muted">{{ __('ui.ratings.intro') }}</p>
        @if ($canManage)
            <a href="{{ route('ratings.comments') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.ratings.bank') }}</a>
        @endif
    </div>

    @if ($isStub)
        <p role="note" class="rounded-lg border border-edge bg-surface-muted px-4 py-2 text-sm font-semibold">{{ __('ui.ratings.stub') }}</p>
    @endif

    @if ($classes->isEmpty())
        <x-ui.card>{{ __('ui.ratings.no_classes') }}</x-ui.card>
    @else
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="class" class="block text-sm font-semibold">{{ __('ui.ratings.class') }}</label>
                <select id="class" wire:model.live="class" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    @foreach ($classes as $option)
                        <option value="{{ $option->id }}">{{ $option->displayName() }} ({{ $option->academicYear->year }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="term" class="block text-sm font-semibold">{{ __('ui.assessments.term') }}</label>
                <select id="term" wire:model.live="term" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    @foreach ($terms as $option)
                        <option value="{{ $option->id }}">{{ __('ui.assessments.term_number', ['number' => $option->number]) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="learner" class="block text-sm font-semibold">{{ __('ui.assessments.learner') }}</label>
                <select id="learner" wire:model.live="learner" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    @foreach ($learners as $option)
                        <option value="{{ $option['id'] }}">{{ $option['name'] }} · {{ $option['admission_no'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($learners === [])
            <x-ui.card>{{ __('ui.assessments.no_learners') }}</x-ui.card>
        @else
            <form wire:submit="save" class="space-y-4" wire:key="ratings-{{ $learner }}-{{ $term }}">
                @error('learner') <p role="alert" class="font-semibold text-danger">{{ $message }}</p> @enderror
                @error('ratings') <p role="alert" class="font-semibold text-danger">{{ $message }}</p> @enderror
                @foreach ($areas as $area => $items)
                    <x-ui.card class="space-y-3">
                        <h2 class="font-semibold">{{ __('ui.ratings.areas.'.$area) }}</h2>
                        @foreach ($items as $code => $name)
                            <div class="grid items-center gap-1 sm:grid-cols-2">
                                <label for="rating-{{ $code }}">{{ $name }}</label>
                                <select id="rating-{{ $code }}" wire:model="ratings.{{ $code }}" class="min-h-11 rounded-lg border border-edge bg-surface-raised px-3 py-2">
                                    <option value="">{{ __('ui.ratings.not_rated') }}</option>
                                    @foreach ($scale as $value => $label)
                                        <option value="{{ $value }}">{{ $value }} · {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </x-ui.card>
                @endforeach

                <x-ui.card class="space-y-3">
                    @if ($bank->isNotEmpty())
                        <div>
                            <label for="pick" class="block text-sm font-semibold">{{ __('ui.ratings.from_bank') }}</label>
                            <select id="pick" x-on:change="if ($event.target.value) { $wire.insert($event.target.value); $event.target.value = '' }" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                                <option value="">{{ __('ui.assessments.choose') }}</option>
                                @foreach ($bank as $entry)
                                    @if ($entry->text_en) <option value="{{ $entry->id }}:en">{{ $entry->text_en }}</option> @endif
                                    @if ($entry->text_sw) <option value="{{ $entry->id }}:sw" lang="sw">{{ $entry->text_sw }}</option> @endif
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label for="comment" class="block text-sm font-semibold">{{ __('ui.ratings.comment') }}</label>
                        <textarea id="comment" wire:model="comment" rows="4" maxlength="1000" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5"></textarea>
                        @error('comment') <p class="mt-1 text-sm font-semibold text-danger">{{ $message }}</p> @enderror
                    </div>
                </x-ui.card>

                <div class="flex items-center gap-3">
                    <x-ui.button type="submit">{{ __('ui.ratings.save') }}</x-ui.button>
                    <p role="status" class="font-semibold">@if ($saved) {{ __('ui.ratings.saved') }} @endif</p>
                </div>
            </form>
        @endif
    @endif
</div>
