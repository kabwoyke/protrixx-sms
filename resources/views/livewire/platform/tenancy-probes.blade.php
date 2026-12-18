<div>
    <x-ui.card>
        <h2 class="text-lg font-semibold">{{ __('ui.probes.heading') }}</h2>

        <form wire:submit="add" class="mt-4 flex gap-2">
            <label for="probe-title" class="sr-only">{{ __('ui.probes.title_label') }}</label>
            <input id="probe-title" type="text" wire:model="title" placeholder="{{ __('ui.probes.title_label') }}"
                   class="w-full rounded-lg border border-edge bg-surface px-3 py-2 text-content">
            <x-ui.button type="submit" data-requires-online>{{ __('ui.probes.add') }}</x-ui.button>
        </form>
        @error('title') <p class="mt-2 text-sm text-content" role="alert">{{ $message }}</p> @enderror

        <ul class="mt-4 divide-y divide-edge-subtle">
            @forelse ($this->probes as $probe)
                <li wire:key="probe-{{ $probe->id }}" class="flex items-center justify-between py-2">
                    <span>{{ $probe->title }}</span>
                    <button type="button" wire:click="remove('{{ $probe->id }}')" class="text-sm text-link underline">{{ __('ui.probes.remove') }}</button>
                </li>
            @empty
                <li class="py-2 text-muted">{{ __('ui.probes.empty') }}</li>
            @endforelse
        </ul>
    </x-ui.card>
</div>
