<div class="mx-auto w-full max-w-3xl space-y-6">
    <h1 class="text-2xl font-bold">{{ $learnerId === null ? __('ui.learners.add') : __('ui.learners.edit') }}</h1>

    <form wire:submit="save" class="space-y-6" novalidate>
        <x-ui.card class="grid gap-4 sm:grid-cols-3">
            <x-ui.field name="first_name" :label="__('ui.learners.first_name')" wire:model="first_name" :error="$errors->first('first_name')" />
            <x-ui.field name="middle_name" :label="__('ui.learners.middle_name')" wire:model="middle_name" :error="$errors->first('middle_name')" />
            <x-ui.field name="last_name" :label="__('ui.learners.last_name')" wire:model="last_name" :error="$errors->first('last_name')" />
            <div>
                <label for="gender" class="block text-sm font-semibold">{{ __('ui.learners.gender') }}</label>
                <select id="gender" wire:model="gender" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    <option value="">—</option>
                    <option value="female">{{ __('ui.learners.genders.female') }}</option>
                    <option value="male">{{ __('ui.learners.genders.male') }}</option>
                </select>
                @error('gender') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
            </div>
            <x-ui.field name="date_of_birth" type="date" :label="__('ui.learners.date_of_birth')" wire:model="date_of_birth" :error="$errors->first('date_of_birth')" />
            <div>
                <label for="county" class="block text-sm font-semibold">{{ __('ui.learners.county') }}</label>
                <select id="county" wire:model="county" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    <option value="">—</option>
                    @foreach ($counties as $name)
                        <option value="{{ $name }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('county') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
            </div>
        </x-ui.card>

        <x-ui.card class="grid gap-4 sm:grid-cols-2">
            <x-ui.field name="admission_no" :label="__('ui.learners.admission_no')" :hint="$learnerId === null ? __('ui.learners.admission_no_hint') : null" wire:model="admission_no" :error="$errors->first('admission_no')" />
            <x-ui.field name="admitted_on" type="date" :label="__('ui.learners.admitted_on')" wire:model="admitted_on" :error="$errors->first('admitted_on')" />
            <x-ui.field name="upi" :label="__('ui.learners.upi')" wire:model="upi" :error="$errors->first('upi')" />
            <x-ui.field name="knec_assessment_no" :label="__('ui.learners.knec_assessment_no')" wire:model="knec_assessment_no" :error="$errors->first('knec_assessment_no')" />
            <x-ui.field name="birth_certificate_no" :label="__('ui.learners.birth_certificate_no')" wire:model="birth_certificate_no" :error="$errors->first('birth_certificate_no')" />
            <x-ui.field name="previous_school" :label="__('ui.learners.previous_school')" wire:model="previous_school" :error="$errors->first('previous_school')" />
        </x-ui.card>

        <x-ui.card>
            <fieldset>
                <legend class="font-semibold">{{ __('ui.learners.special_needs') }}</legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-3">
                    @foreach ($needs as $need)
                        <label wire:key="need-{{ $need }}" class="flex items-center gap-3">
                            <input type="checkbox" value="{{ $need }}" wire:model="special_needs" class="size-5 rounded border-edge accent-primary-700">
                            <span>{{ __('ui.learners.needs.'.$need) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </x-ui.card>

        <div class="flex gap-3">
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('ui.save') }}</x-ui.button>
            <a href="{{ $learnerId === null ? route('learners.index') : route('learners.show', $learnerId) }}" wire:navigate class="inline-flex min-h-11 items-center px-4 font-semibold text-primary-700 underline">{{ __('ui.cancel') }}</a>
        </div>
    </form>
</div>
