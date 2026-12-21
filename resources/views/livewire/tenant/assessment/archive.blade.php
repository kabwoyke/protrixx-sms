<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="space-y-1">
        <a href="{{ route('assessments.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.assessments.title') }}</a>
        <h1 class="text-2xl font-bold">{{ __('ui.archive.title') }}</h1>
        <p class="text-muted">{{ __('ui.archive.intro') }}</p>
    </div>

    <x-ui.card class="space-y-3">
        <p class="text-sm">{{ __('ui.archive.columns') }}</p>
        <div class="flex flex-wrap gap-4">
            <a href="{{ route('archive.export', ['template' => 1]) }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.archive.template') }}</a>
            <a href="{{ route('archive.export') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.archive.export') }}</a>
        </div>
        <form wire:submit="check" class="space-y-3">
            <label for="file" class="block text-sm font-semibold">{{ __('ui.archive.file') }}</label>
            <input id="file" type="file" wire:model="file" accept=".csv" class="block">
            @error('file') <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p> @enderror
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="file,check,import">{{ __('ui.archive.check') }}</x-ui.button>
                @if ($report !== [] && $report['error_count'] === 0 && $report['new'] > 0 && ! $report['imported'])
                    <x-ui.button type="button" wire:click="import" wire:loading.attr="disabled" wire:target="import">{{ __('ui.archive.import') }}</x-ui.button>
                @endif
            </div>
        </form>

        @if ($report !== [])
            <p role="status" class="font-semibold">
                {{ __($report['imported'] ? 'ui.archive.done' : 'ui.archive.summary', ['total' => $report['total'], 'new' => $report['new'], 'same' => $report['same'], 'errors' => $report['error_count']]) }}
            </p>
            @if ($report['errors'] !== [])
                <ul class="list-disc pl-5 text-sm">
                    @foreach ($report['errors'] as $line)
                        <li wire:key="error-{{ $line['row'] }}">{{ __('ui.archive.row', ['row' => $line['row']]) }} {{ $line['error'] }}</li>
                    @endforeach
                </ul>
            @endif
        @endif
    </x-ui.card>

    @error('batch') <p role="alert" class="font-semibold text-danger">{{ $message }}</p> @enderror

    <ul class="space-y-3">
        @forelse ($batches as $batch)
            <li wire:key="batch-{{ $batch->id }}">
                <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $batch->original_name }}</p>
                        <p class="text-sm text-muted">{{ __('ui.archive.batch', ['rows' => $batch->total_rows, 'date' => $batch->created_at->timezone('Africa/Nairobi')->format('j M Y')]) }}</p>
                    </div>
                    @if ($batch->rolled_back_at)
                        <x-ui.badge variant="neutral">{{ __('ui.archive.undone') }}</x-ui.badge>
                    @else
                        <x-ui.button type="button" variant="secondary" wire:click="rollback('{{ $batch->id }}')" wire:confirm="{{ __('ui.archive.rollback_warning') }}">{{ __('ui.archive.rollback') }}</x-ui.button>
                    @endif
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.archive.empty') }}</x-ui.card></li>
        @endforelse
    </ul>
    {{ $batches->links() }}
</div>
