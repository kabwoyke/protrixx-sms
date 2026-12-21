<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="space-y-1">
        <a href="{{ route('ratings.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.ratings.title') }}</a>
        <h1 class="text-2xl font-bold">{{ __('ui.ratings.bank') }}</h1>
        <p class="text-muted">{{ __('ui.ratings.bank_intro') }}</p>
    </div>

    <x-ui.card>
        <form wire:submit="add" class="space-y-4" novalidate>
            <x-ui.field name="english" :label="__('ui.ratings.english')" wire:model="english" :error="$errors->first('text_en')" />
            <x-ui.field name="kiswahili" :label="__('ui.ratings.kiswahili')" wire:model="kiswahili" :error="$errors->first('text_sw')" />
            <x-ui.button type="submit">{{ __('ui.ratings.add') }}</x-ui.button>
        </form>
    </x-ui.card>

    <ul class="space-y-2">
        @forelse ($entries as $entry)
            <li wire:key="entry-{{ $entry->id }}">
                <x-ui.card class="flex items-start justify-between gap-3">
                    <div>
                        @if ($entry->text_en) <p>{{ $entry->text_en }}</p> @endif
                        @if ($entry->text_sw) <p lang="sw" class="text-muted">{{ $entry->text_sw }}</p> @endif
                    </div>
                    <x-ui.button type="button" variant="secondary" wire:click="delete('{{ $entry->id }}')" wire:confirm="{{ __('ui.ratings.delete_warning') }}">{{ __('ui.assessments.delete') }}</x-ui.button>
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.ratings.bank_empty') }}</x-ui.card></li>
        @endforelse
    </ul>
    {{ $entries->links() }}
</div>
