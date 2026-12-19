<div class="mx-auto w-full max-w-3xl space-y-6">
    <h1 class="text-2xl font-bold">{{ __($applicationId ? 'ui.admissions.edit' : 'ui.admissions.new') }}</h1>

    <x-ui.card>
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2" novalidate>
            @error('status') <p role="alert" class="text-sm font-medium text-danger sm:col-span-2">{{ $message }}</p> @enderror

            @foreach ([
                'academic_year_id' => [__('ui.classes.year'), $years->pluck('year', 'id')->all(), false],
                'level_id' => [__('ui.classes.level'), $levels->pluck('name', 'id')->all(), true],
            ] as $field => [$label, $options, $live])
                <div>
                    <label for="{{ $field }}" class="block text-sm font-semibold">{{ $label }}</label>
                    <select id="{{ $field }}" wire:model{{ $live ? '.live' : '' }}="{{ $field }}" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">—</option>
                        @foreach ($options as $value => $text)
                            <option value="{{ $value }}">{{ $text }}</option>
                        @endforeach
                    </select>
                    @error($field) <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <x-ui.field name="first_name" :label="__('ui.learners.first_name')" wire:model="first_name" :error="$errors->first('first_name')" />
            <x-ui.field name="middle_name" :label="__('ui.learners.middle_name')" wire:model="middle_name" :error="$errors->first('middle_name')" />
            <x-ui.field name="last_name" :label="__('ui.learners.last_name')" wire:model="last_name" :error="$errors->first('last_name')" />
            <div>
                <label for="gender" class="block text-sm font-semibold">{{ __('ui.learners.gender') }}</label>
                <select id="gender" wire:model="gender" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    <option value="">—</option>
                    @foreach (['female', 'male'] as $g)
                        <option value="{{ $g }}">{{ __('ui.learners.genders.'.$g) }}</option>
                    @endforeach
                </select>
                @error('gender') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
            </div>
            <x-ui.field name="date_of_birth" type="date" :label="__('ui.learners.date_of_birth')" wire:model="date_of_birth" :error="$errors->first('date_of_birth')" />
            <x-ui.field name="previous_school" :label="__('ui.learners.previous_school')" wire:model="previous_school" :error="$errors->first('previous_school')" />

            @if ($seniorIntake)
                <div>
                    <label for="pathway" class="block text-sm font-semibold">{{ __('ui.admissions.pathway') }}</label>
                    <select id="pathway" wire:model="pathway" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">—</option>
                        @foreach ($pathways as $option)
                            <option value="{{ $option }}">{{ __('ui.admissions.pathways.'.$option) }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.field name="subject_combination" :label="__('ui.admissions.combination')" wire:model="subject_combination" :error="$errors->first('subject_combination')" />
            @endif

            <h2 class="text-lg font-semibold sm:col-span-2">{{ __('ui.learners.guardians') }}</h2>
            <x-ui.field name="guardian_name" :label="__('ui.learners.guardian_name')" wire:model="guardian_name" :error="$errors->first('guardian_name')" />
            <x-ui.field name="guardian_phone" type="tel" :label="__('ui.learners.phone')" :hint="__('ui.learners.phone_hint')" wire:model="guardian_phone" :error="$errors->first('guardian_phone')" />
            <x-ui.field name="guardian_email" type="email" :label="__('ui.learners.email')" wire:model="guardian_email" :error="$errors->first('guardian_email')" />
            <div>
                <label for="relationship" class="block text-sm font-semibold">{{ __('ui.learners.relationship') }}</label>
                <select id="relationship" wire:model="relationship" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    @foreach ($relationships as $r)
                        <option value="{{ $r }}">{{ __('ui.learners.relationships.'.$r) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="preferred_language" class="block text-sm font-semibold">{{ __('ui.learners.language') }}</label>
                <select id="preferred_language" wire:model="preferred_language" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    @foreach ($languages as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-3 sm:col-span-2">
                <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
                <a href="{{ route('admissions.index') }}" wire:navigate class="inline-flex min-h-11 items-center px-3 font-semibold text-primary-700 underline">{{ __('ui.cancel') }}</a>
            </div>
        </form>
    </x-ui.card>
</div>
