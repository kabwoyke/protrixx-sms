<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ $batch->original_name }}</h1>
            <p class="text-muted"><x-ui.badge variant="neutral">{{ __('ui.imports.status.'.$batch->status) }}</x-ui.badge></p>
        </div>
        <a href="{{ route('imports.index') }}" wire:navigate class="inline-flex min-h-11 items-center px-3 font-semibold text-primary-700 underline">{{ __('ui.imports.back') }}</a>
    </div>

    <x-ui.card class="space-y-3">
        @if ($batch->status === 'checked')
            <p>{{ __('ui.imports.ready', ['good' => $batch->total_rows - $batch->error_rows, 'total' => $batch->total_rows, 'errors' => $batch->error_rows]) }}</p>
            @if ($batch->total_rows > $batch->error_rows && ! $operation?->isActive())
                <x-ui.button type="button" wire:click="commit" wire:loading.attr="disabled" wire:confirm="{{ __('ui.imports.confirm_commit') }}">{{ __('ui.imports.commit', ['count' => $batch->total_rows - $batch->error_rows]) }}</x-ui.button>
            @endif
        @elseif ($batch->status === 'imported')
            <p>{{ __('ui.imports.done', ['count' => $batch->imported_rows]) }}</p>
            <p class="text-sm text-muted">{{ __('ui.imports.rollback_help') }}</p>
            <x-ui.button type="button" variant="secondary" wire:click="rollback" wire:loading.attr="disabled" wire:confirm="{{ __('ui.imports.confirm_rollback') }}">{{ __('ui.imports.rollback') }}</x-ui.button>
        @else
            <p>{{ __('ui.imports.rolled_back') }}</p>
        @endif
        <x-operation-status :operation="$operation" />
        @error('operation') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
        <p wire:loading wire:target="commit,rollback" role="status" class="text-sm text-muted">{{ __('ui.imports.working') }}</p>
        @error('batch') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
    </x-ui.card>

    @if ($problems->total() > 0)
        <section class="space-y-3" aria-labelledby="problems-h">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="problems-h" class="text-lg font-semibold">{{ __('ui.imports.problems') }}</h2>
                <a href="{{ route('imports.errors', $batch) }}" class="font-semibold text-primary-700 underline">{{ __('ui.imports.download_errors') }}</a>
            </div>
            <x-ui.card>
                <ul class="divide-y divide-edge">
                    @foreach ($problems as $row)
                        <li wire:key="row-{{ $row->id }}" class="py-2">
                            <span class="font-semibold">{{ __('ui.imports.row', ['number' => $row->row_number]) }}</span>
                            <span>{{ implode(' ', $row->errors ?? []) }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
            <div>{{ $problems->links() }}</div>
        </section>
    @endif
</div>
