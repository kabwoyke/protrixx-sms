<div>
    <label for="employment_type" class="block text-sm font-semibold">{{ __('ui.staff.employment_type') }}</label>
    <select id="employment_type" wire:model="employment_type" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
        @foreach ($types as $type)
            <option value="{{ $type->value }}">{{ __('ui.staff.types.'.$type->value) }}</option>
        @endforeach
    </select>
</div>
<x-ui.field name="tsc_no" :label="__('ui.staff.tsc_no')" wire:model="tsc_no" :error="$errors->first('tsc_no')" />
<x-ui.field name="job_title" :label="__('ui.staff.job_title')" wire:model="job_title" :error="$errors->first('job_title')" />
<x-ui.field name="joined_on" type="date" :label="__('ui.staff.joined_on')" wire:model="joined_on" :error="$errors->first('joined_on')" />
<x-ui.field name="subjects" :label="__('ui.staff.subjects')" :hint="__('ui.staff.subjects_hint')" wire:model="subjects" :error="$errors->first('subjects')" />
