<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ $application->fullName() }}</h1>
            <p class="text-muted">{{ $application->level->name }}, {{ $application->academicYear->year }} · <x-ui.badge variant="neutral">{{ __('ui.admissions.status.'.$application->status->value) }}</x-ui.badge></p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admissions.index') }}" wire:navigate class="inline-flex min-h-11 items-center px-3 font-semibold text-primary-700 underline">{{ __('ui.admissions.back') }}</a>
            @if ($application->status->isOpen())
                <a href="{{ route('admissions.edit', $application) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-lg border border-edge px-4 font-semibold">{{ __('ui.learners.edit') }}</a>
            @endif
        </div>
    </div>

    <x-ui.card>
        <dl class="grid gap-3 sm:grid-cols-3">
            @foreach ([
                __('ui.learners.gender') => __('ui.learners.genders.'.$application->gender),
                __('ui.learners.date_of_birth') => $application->date_of_birth->format('d M Y'),
                __('ui.learners.previous_school') => $application->previous_school,
                __('ui.learners.guardian_name') => $application->guardian_name.' ('.__('ui.learners.relationships.'.$application->relationship).')',
                __('ui.learners.phone') => $application->guardian_phone,
                __('ui.learners.email') => $application->guardian_email,
                __('ui.admissions.pathway') => $application->pathway ? __('ui.admissions.pathways.'.$application->pathway) : null,
                __('ui.admissions.combination') => $application->subject_combination,
                __('ui.admissions.decision_note') => $application->decision_note,
            ] as $label => $value)
                <div>
                    <dt class="text-sm text-muted">{{ $label }}</dt>
                    <dd class="font-medium">{{ $value ?: '—' }}</dd>
                </div>
            @endforeach
        </dl>
    </x-ui.card>

    @error('status') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror

    @if ($application->status->isOpen())
        <x-ui.card>
            <form wire:submit="schedule" class="space-y-3" novalidate>
                <h2 class="text-lg font-semibold">{{ __('ui.admissions.interview') }}</h2>
                <x-ui.field name="interviewOn" type="date" :label="__('ui.admissions.interview_on')" wire:model="interviewOn" :error="$errors->first('interview_on')" />
                <div>
                    <label for="interviewNotes" class="block text-sm font-semibold">{{ __('ui.admissions.interview_notes') }}</label>
                    <textarea id="interviewNotes" wire:model="interviewNotes" rows="3" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5"></textarea>
                </div>
                <x-ui.button type="submit" variant="secondary">{{ __('ui.save') }}</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-semibold">{{ __('ui.admissions.decision') }}</h2>
            @if ($classes->isNotEmpty())
                <div>
                    <label for="classGroupId" class="block text-sm font-semibold">{{ __('ui.lifecycle.target_optional') }}</label>
                    <select id="classGroupId" wire:model="classGroupId" class="mt-1.5 block rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">—</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->displayName() }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            @error('class') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
            @error('duplicate')
                <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p>
                <label class="flex items-center gap-3"><input type="checkbox" wire:model="allowDuplicate" class="size-5 rounded border-edge accent-primary-700"> {{ __('ui.admissions.allow_duplicate') }}</label>
            @enderror
            <x-ui.button type="button" wire:click="admit" wire:confirm="{{ __('ui.admissions.confirm_admit') }}">{{ __('ui.admissions.admit') }}</x-ui.button>

            <form wire:submit="decline" wire:confirm="{{ __('ui.admissions.confirm_decline') }}" class="space-y-3 border-t border-edge pt-3">
                <x-ui.field name="declineReason" :label="__('ui.admissions.decline_reason')" wire:model="declineReason" :error="$errors->first('decision_note')" />
                <x-ui.button type="submit" variant="secondary">{{ __('ui.admissions.decline') }}</x-ui.button>
            </form>
        </x-ui.card>
    @elseif ($application->learner)
        <x-ui.card class="flex flex-wrap items-center gap-4">
            <a href="{{ route('learners.show', $application->learner) }}" wire:navigate class="font-semibold text-primary-700 underline">{{ __('ui.admissions.open_learner', ['number' => $application->learner->admission_no]) }}</a>
            <a href="{{ route('admissions.letter', $application) }}" class="inline-flex min-h-11 items-center rounded-lg border border-edge px-4 font-semibold">{{ __('ui.admissions.letter') }}</a>
        </x-ui.card>
    @endif
</div>
