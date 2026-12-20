<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.privacy.title') }}</h1>
        <p class="text-muted">{{ __('ui.privacy.intro') }}</p>
    </div>

    @foreach (['request', 'confirmation'] as $key)
        @error($key) <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
    @endforeach

    <x-ui.card>
        <form wire:submit="open" class="grid gap-4 sm:grid-cols-2" novalidate>
            <x-ui.field name="admissionNo" :label="__('ui.learners.admission_no')" wire:model="admissionNo" :error="$errors->first('admission_no')" />
            <div>
                <label for="type" class="block text-sm font-semibold">{{ __('ui.privacy.type') }}</label>
                <select id="type" wire:model="type" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    @foreach ($types as $option)
                        <option value="{{ $option->value }}">{{ __('ui.privacy.types.'.$option->value) }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.field name="requestedBy" :label="__('ui.privacy.requested_by')" wire:model="requestedBy" :error="$errors->first('requested_by')" />
            <x-ui.field name="receivedOn" type="date" :label="__('ui.privacy.received_on')" wire:model="receivedOn" :error="$errors->first('received_on')" />
            <div class="sm:col-span-2">
                <x-ui.field name="note" :label="__('ui.privacy.note')" wire:model="note" :error="$errors->first('note')" />
            </div>
            <div><x-ui.button type="submit">{{ __('ui.privacy.log') }}</x-ui.button></div>
        </form>
    </x-ui.card>

    <ul class="space-y-3">
        @forelse ($requests as $request)
            <li wire:key="request-{{ $request->id }}">
                <x-ui.card class="space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ __('ui.privacy.types.'.$request->type->value) }}:
                                @if ($request->learner)
                                    <a href="{{ route('learners.show', $request->learner) }}" wire:navigate class="text-primary-700 underline">{{ $request->learner->fullName() }}</a>
                                @else
                                    {{ __('ui.privacy.erased_learner') }}
                                @endif
                            </p>
                            <p class="text-sm text-muted">{{ $request->received_on->format('d M Y') }}@if ($request->requested_by) · {{ $request->requested_by }}@endif</p>
                            @if ($request->note)<p class="text-sm">{{ $request->note }}</p>@endif
                        </div>
                        <x-ui.badge variant="neutral">{{ __('ui.privacy.status.'.$request->status) }}</x-ui.badge>
                    </div>

                    @if ($request->learner?->processing_restricted_at)
                        <div class="flex flex-wrap items-center gap-3">
                            <p class="text-sm font-semibold">{{ __('ui.privacy.restricted') }}</p>
                            <x-ui.button type="button" variant="secondary" wire:click="restrict('{{ $request->id }}', false)">{{ __('ui.privacy.lift') }}</x-ui.button>
                        </div>
                    @endif

                    @if ($request->status === 'open')
                        <div class="flex flex-wrap items-end gap-3">
                            @if ($request->type->value === 'export')
                                <x-ui.button type="button" wire:click="export('{{ $request->id }}')">{{ __('ui.privacy.download') }}</x-ui.button>
                            @elseif ($request->type->value === 'restrict' && ! $request->learner?->processing_restricted_at)
                                <x-ui.button type="button" wire:click="restrict('{{ $request->id }}', true)">{{ __('ui.privacy.restrict') }}</x-ui.button>
                            @elseif ($request->type->value === 'correct' && $request->learner)
                                <a href="{{ route('learners.edit', $request->learner) }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.privacy.correct') }}</a>
                            @endif

                            @if ($request->type->value === 'erase')
                                <x-ui.field name="confirmation" :label="__('ui.privacy.confirm_label', ['number' => $request->learner?->admission_no])" wire:model="confirmation" />
                                <x-ui.button type="button" wire:click="erase('{{ $request->id }}')" wire:confirm="{{ __('ui.privacy.confirm_erase') }}">{{ __('ui.privacy.erase') }}</x-ui.button>
                            @else
                                <x-ui.button type="button" variant="secondary" wire:click="close('{{ $request->id }}', true)">{{ __('ui.privacy.complete') }}</x-ui.button>
                            @endif
                            <x-ui.button type="button" variant="secondary" wire:click="close('{{ $request->id }}', false)">{{ __('ui.privacy.reject') }}</x-ui.button>
                        </div>
                    @endif
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.privacy.empty') }}</x-ui.card></li>
        @endforelse
    </ul>

    {{ $requests->links() }}
</div>
