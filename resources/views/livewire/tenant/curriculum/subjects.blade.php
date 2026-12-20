<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.subjects.title') }}</h1>
        <p class="text-muted">{{ __('ui.subjects.intro') }}</p>
    </div>

    @if ($bands === [])
        <x-ui.card>{{ __('ui.subjects.no_bands') }}</x-ui.card>
    @else
        <div>
            <label for="band" class="block text-sm font-semibold">{{ __('ui.subjects.band') }}</label>
            <select id="band" wire:model.live="band" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                @foreach ($bands as $option)
                    <option value="{{ $option }}">{{ __('ui.subjects.bands.'.$option) }}</option>
                @endforeach
            </select>
        </div>

        @if ($band === 'senior')
            <a href="{{ route('pathways.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.pathways.title') }}</a>
        @endif

        @if ($canManage && $available > 0)
            <x-ui.button type="button" variant="secondary" wire:click="adopt">{{ __('ui.subjects.adopt', ['count' => $available]) }}</x-ui.button>
        @endif

        <ul class="space-y-3">
            @forelse ($subjects as $subject)
                <li wire:key="subject-{{ $subject->id }}">
                    <x-ui.card class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold">{{ $subject->name }}</p>
                                <p class="flex flex-wrap gap-2 text-sm text-muted">
                                    @if ($subject->catalogueSubject === null) <span>{{ __('ui.subjects.own') }}</span> @endif
                                    @if ($subject->catalogueSubject?->is_stub) <x-ui.badge variant="neutral">{{ __('ui.subjects.stub') }}</x-ui.badge> @endif
                                    @if ($subject->subject_group) <span>{{ $subject->subject_group }}</span> @endif
                                    @if ($subject->pathway) <span>{{ __('ui.admissions.pathways.'.$subject->pathway) }}</span> @endif
                                    @unless ($subject->is_active) <x-ui.badge variant="neutral">{{ __('ui.subjects.off') }}</x-ui.badge> @endunless
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if ($subject->catalogueSubject)
                                    <x-ui.button type="button" variant="secondary" wire:click="toggle('{{ $subject->id }}')" aria-expanded="{{ $openId === $subject->id ? 'true' : 'false' }}">{{ __('ui.subjects.strands') }}</x-ui.button>
                                @endif
                                @if ($canManage)
                                    <x-ui.button type="button" variant="secondary" wire:click="edit('{{ $subject->id }}')">{{ __('ui.learners.edit') }}</x-ui.button>
                                    <x-ui.button type="button" variant="secondary" wire:click="setActive('{{ $subject->id }}', {{ $subject->is_active ? 'false' : 'true' }})">{{ $subject->is_active ? __('ui.subjects.switch_off') : __('ui.subjects.switch_on') }}</x-ui.button>
                                @endif
                            </div>
                        </div>
                        @if ($openId === $subject->id)
                            @forelse ($strands ?? [] as $strand)
                                <div>
                                    <p class="font-semibold">{{ $strand->name }}</p>
                                    <ul class="list-disc pl-5 text-sm">
                                        @foreach ($strand->subStrands as $subStrand)
                                            <li>{{ $subStrand->name }}
                                                <ul class="list-disc pl-5 text-muted">
                                                    @foreach ($subStrand->outcomes as $outcome)
                                                        <li>{{ $outcome->statement }}</li>
                                                    @endforeach
                                                </ul>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @empty
                                <p class="text-sm text-muted">{{ __('ui.subjects.no_strands') }}</p>
                            @endforelse
                        @endif
                    </x-ui.card>
                </li>
            @empty
                <li><x-ui.card>{{ __('ui.subjects.empty') }}</x-ui.card></li>
            @endforelse
        </ul>

        @if ($canManage)
            <x-ui.card>
                <form wire:submit="save" class="grid gap-4 sm:grid-cols-2" novalidate>
                    <p class="font-semibold sm:col-span-2">{{ $editingId ? __('ui.subjects.edit_title') : __('ui.subjects.add_own') }}</p>
                    <x-ui.field name="name" :label="__('ui.subjects.name')" wire:model="name" :error="$errors->first('name')" />
                    <x-ui.field name="group" :label="__('ui.subjects.group')" wire:model="group" :error="$errors->first('subject_group')" />
                    @if ($band === 'senior')
                        <div>
                            <label for="pathway" class="block text-sm font-semibold">{{ __('ui.admissions.pathway') }}</label>
                            <select id="pathway" wire:model="pathway" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                                <option value="">{{ __('ui.subjects.no_pathway') }}</option>
                                @foreach ($pathways as $option)
                                    <option value="{{ $option }}">{{ __('ui.admissions.pathways.'.$option) }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="flex gap-3 sm:col-span-2">
                        <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
                        @if ($editingId)
                            <x-ui.button type="button" variant="secondary" wire:click="cancel">{{ __('ui.cancel') }}</x-ui.button>
                        @endif
                    </div>
                </form>
            </x-ui.card>
        @endif
    @endif
</div>
