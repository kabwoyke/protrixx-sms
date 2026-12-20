<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.pathways.title') }}</h1>
        <p class="text-muted">{{ __('ui.pathways.intro') }}</p>
    </div>

    <x-ui.card class="space-y-3">
        <fieldset class="space-y-2" @disabled(! $canManage)>
            <legend class="font-semibold">{{ __('ui.pathways.offered') }}</legend>
            @foreach ($pathways as $option)
                <label class="flex min-h-11 items-center gap-3">
                    <input type="checkbox" value="{{ $option }}" wire:model="offered" class="size-5">
                    <span>{{ __('ui.admissions.pathways.'.$option) }}</span>
                </label>
            @endforeach
        </fieldset>
        @if ($canManage)
            <x-ui.button type="button" wire:click="saveOffered">{{ __('ui.save') }}</x-ui.button>
            @if ($saved) <p role="status" class="text-sm">{{ __('ui.pathways.saved') }}</p> @endif
        @endif
    </x-ui.card>

    <section class="space-y-3" aria-labelledby="combinations-h">
        <h2 id="combinations-h" class="text-lg font-semibold">{{ __('ui.pathways.combinations') }}</h2>
        <ul class="space-y-3">
            @forelse ($combinations as $combination)
                <li wire:key="combination-{{ $combination->id }}">
                    <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $combination->name }} @unless ($combination->is_active) <x-ui.badge variant="neutral">{{ __('ui.subjects.off') }}</x-ui.badge> @endunless</p>
                            <p class="text-sm text-muted">{{ __('ui.admissions.pathways.'.$combination->pathway) }} · {{ $combination->subjects->pluck('name')->join(', ') }}</p>
                        </div>
                        @if ($canManage)
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button type="button" variant="secondary" wire:click="edit('{{ $combination->id }}')">{{ __('ui.learners.edit') }}</x-ui.button>
                                <x-ui.button type="button" variant="secondary" wire:click="setActive('{{ $combination->id }}', {{ $combination->is_active ? 'false' : 'true' }})">{{ $combination->is_active ? __('ui.subjects.switch_off') : __('ui.subjects.switch_on') }}</x-ui.button>
                            </div>
                        @endif
                    </x-ui.card>
                </li>
            @empty
                <li><x-ui.card>{{ __('ui.pathways.none') }}</x-ui.card></li>
            @endforelse
        </ul>
    </section>

    @if ($canManage)
        <x-ui.card>
            @if ($subjects->isEmpty())
                <p>{{ __('ui.pathways.no_subjects') }}</p>
            @else
                <form wire:submit="save" class="space-y-4" novalidate>
                    <p class="font-semibold">{{ $editingId ? __('ui.pathways.edit') : __('ui.pathways.add') }}</p>
                    <x-ui.field name="name" :label="__('ui.subjects.name')" wire:model="name" :error="$errors->first('name')" />
                    <div>
                        <label for="pathway" class="block text-sm font-semibold">{{ __('ui.admissions.pathway') }}</label>
                        <select id="pathway" wire:model="pathway" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                            <option value="">{{ __('ui.pathways.choose') }}</option>
                            @foreach ($offered as $option)
                                <option value="{{ $option }}">{{ __('ui.admissions.pathways.'.$option) }}</option>
                            @endforeach
                        </select>
                        @error('pathway') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                    <fieldset class="grid gap-1 sm:grid-cols-2">
                        <legend class="text-sm font-semibold">{{ __('ui.subjects.title') }}</legend>
                        @foreach ($subjects as $subject)
                            <label class="flex min-h-11 items-center gap-3" wire:key="pick-{{ $subject->id }}">
                                <input type="checkbox" value="{{ $subject->id }}" wire:model="subjectIds" class="size-5">
                                <span>{{ $subject->name }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                    @error('subject_ids') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    <div class="flex gap-3">
                        <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
                        @if ($editingId)
                            <x-ui.button type="button" variant="secondary" wire:click="cancel">{{ __('ui.cancel') }}</x-ui.button>
                        @endif
                    </div>
                </form>
            @endif
        </x-ui.card>
    @endif
</div>
