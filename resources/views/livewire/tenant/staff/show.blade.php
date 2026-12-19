<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ $membership->user->name }}</h1>
            <p class="text-muted">{{ collect([$membership->user->email, $membership->user->phone])->filter()->join(' · ') }}</p>
            <p class="text-sm text-muted">{{ $membership->user->roles->pluck('name')->join(', ') ?: __('ui.staff.no_roles') }}</p>
        </div>
        <a href="{{ route('staff.index') }}" wire:navigate class="inline-flex min-h-11 items-center px-3 font-semibold text-primary-700 underline">{{ __('ui.staff.back') }}</a>
    </div>

    @if (session('staff'))
        <x-ui.alert variant="info">{{ session('staff') }}</x-ui.alert>
    @endif

    <x-ui.card>
        @if ($canManage)
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2" novalidate>
                @include('livewire.tenant.staff.profile-fields')
                <div class="flex items-center gap-3 sm:col-span-2">
                    <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
                    @if ($saved) <span role="status" class="text-sm text-muted">{{ __('ui.staff.saved') }}</span> @endif
                </div>
            </form>
        @elseif ($profile)
            <dl class="grid gap-3 sm:grid-cols-3">
                @foreach ([
                    __('ui.staff.employment_type') => __('ui.staff.types.'.$profile->employment_type->value),
                    __('ui.staff.tsc_no') => $profile->tsc_no,
                    __('ui.staff.job_title') => $profile->job_title,
                    __('ui.staff.joined_on') => $profile->joined_on?->format('d M Y'),
                    __('ui.staff.subjects') => implode(', ', $profile->subjects ?? []),
                ] as $label => $value)
                    <div><dt class="text-sm text-muted">{{ $label }}</dt><dd class="font-medium">{{ $value ?: '—' }}</dd></div>
                @endforeach
            </dl>
        @else
            <p>{{ __('ui.staff.no_record') }}</p>
        @endif
    </x-ui.card>

    @if ($profile)
        <section class="space-y-3" aria-labelledby="qual-h">
            <h2 id="qual-h" class="text-lg font-semibold">{{ __('ui.staff.qualifications') }}</h2>
            <x-ui.card class="space-y-3">
                <ul class="space-y-2">
                    @forelse ($profile->qualifications as $qualification)
                        <li wire:key="q-{{ $qualification->id }}" class="flex flex-wrap items-center justify-between gap-3">
                            <span>{{ collect([$qualification->title, $qualification->institution, $qualification->year_obtained])->filter()->join(' · ') }}</span>
                            @if ($canManage) <x-ui.button variant="secondary" wire:click="removeQualification('{{ $qualification->id }}')" wire:confirm="{{ __('ui.staff.confirm_remove') }}">{{ __('ui.learners.remove') }}</x-ui.button> @endif
                        </li>
                    @empty
                        <li class="text-muted">{{ __('ui.staff.none_recorded') }}</li>
                    @endforelse
                </ul>
                @if ($canManage)
                    <form wire:submit="addQualification" class="grid gap-3 sm:grid-cols-4" novalidate>
                        <x-ui.field name="q_title" :label="__('ui.staff.qualification')" wire:model="q_title" :error="$errors->first('q_title')" />
                        <x-ui.field name="q_institution" :label="__('ui.staff.institution')" wire:model="q_institution" :error="$errors->first('q_institution')" />
                        <x-ui.field name="q_year" type="number" :label="__('ui.staff.year')" wire:model="q_year" :error="$errors->first('q_year')" />
                        <div class="flex items-end"><x-ui.button type="submit" variant="secondary">{{ __('ui.staff.add') }}</x-ui.button></div>
                    </form>
                @endif
            </x-ui.card>
        </section>

        <section class="space-y-3" aria-labelledby="con-h">
            <h2 id="con-h" class="text-lg font-semibold">{{ __('ui.staff.contracts') }}</h2>
            <x-ui.card class="space-y-3">
                <ul class="space-y-2">
                    @forelse ($profile->contracts as $contract)
                        <li wire:key="c-{{ $contract->id }}" class="flex flex-wrap items-center justify-between gap-3">
                            <span>{{ $contract->starts_on->format('d M Y') }} – {{ $contract->ends_on?->format('d M Y') ?? __('ui.staff.open_ended') }} {{ $contract->note ? '· '.$contract->note : '' }}</span>
                            @if ($canManage) <x-ui.button variant="secondary" wire:click="removeContract('{{ $contract->id }}')" wire:confirm="{{ __('ui.staff.confirm_remove') }}">{{ __('ui.learners.remove') }}</x-ui.button> @endif
                        </li>
                    @empty
                        <li class="text-muted">{{ __('ui.staff.none_recorded') }}</li>
                    @endforelse
                </ul>
                @if ($canManage)
                    <form wire:submit="addContract" class="grid gap-3 sm:grid-cols-4" novalidate>
                        <x-ui.field name="c_starts" type="date" :label="__('ui.staff.starts')" wire:model="c_starts" :error="$errors->first('c_starts')" />
                        <x-ui.field name="c_ends" type="date" :label="__('ui.staff.ends')" wire:model="c_ends" :error="$errors->first('c_ends')" />
                        <x-ui.field name="c_note" :label="__('ui.lifecycle.note')" wire:model="c_note" :error="$errors->first('c_note')" />
                        <div class="flex items-end"><x-ui.button type="submit" variant="secondary">{{ __('ui.staff.add') }}</x-ui.button></div>
                    </form>
                @endif
            </x-ui.card>
        </section>
    @endif
</div>
