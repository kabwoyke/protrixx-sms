<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.imports.title') }}</h1>
        <p class="text-muted">{{ __('ui.imports.intro') }}</p>
    </div>

    <x-ui.card class="space-y-4">
        <h2 class="text-lg font-semibold">{{ __('ui.imports.step_template') }}</h2>
        <p class="text-sm text-muted">{{ __('ui.imports.template_help') }}</p>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('imports.template', 'xlsx') }}" class="font-semibold text-primary-700 underline">{{ __('ui.imports.template_xlsx') }}</a>
            <a href="{{ route('imports.template', 'csv') }}" class="font-semibold text-primary-700 underline">{{ __('ui.imports.template_csv') }}</a>
        </div>

        <h2 class="text-lg font-semibold">{{ __('ui.imports.step_check') }}</h2>
        <form wire:submit="check" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="academicYearId" class="block text-sm font-semibold">{{ __('ui.imports.year') }}</label>
                <select id="academicYearId" wire:model="academicYearId" class="mt-1.5 block rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    <option value="">—</option>
                    @foreach ($years as $year)
                        <option value="{{ $year->id }}">{{ $year->year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="file" class="block text-sm font-semibold">{{ __('ui.imports.file') }}</label>
                <input id="file" type="file" wire:model="file" accept=".csv,.xlsx" class="mt-1.5 block">
                @error('file') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
            </div>
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="file,check">{{ __('ui.imports.check') }}</x-ui.button>
            <p wire:loading wire:target="check" role="status" class="text-sm text-muted">{{ __('ui.imports.working') }}</p>
        </form>
    </x-ui.card>

    @if ($canExport)
        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-semibold">{{ __('ui.imports.export') }}</h2>
            <p class="text-sm text-muted">{{ __('ui.imports.export_help') }}</p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('imports.export', 'xlsx') }}" class="font-semibold text-primary-700 underline">{{ __('ui.imports.export_xlsx') }}</a>
                <a href="{{ route('imports.export', 'csv') }}" class="font-semibold text-primary-700 underline">{{ __('ui.imports.export_csv') }}</a>
                <a href="{{ route('imports.nemis', 'csv') }}" class="font-semibold text-primary-700 underline">{{ __('ui.imports.export_nemis') }}</a>
            </div>
        </x-ui.card>
    @endif

    <section class="space-y-3" aria-labelledby="past-h">
        <h2 id="past-h" class="text-lg font-semibold">{{ __('ui.imports.recent') }}</h2>
        @forelse ($batches as $batch)
            <x-ui.card wire:key="batch-{{ $batch->id }}" class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <a href="{{ route('imports.show', $batch) }}" wire:navigate class="font-semibold text-primary-700 underline">{{ $batch->original_name }}</a>
                    <p class="text-sm text-muted">{{ \App\Support\Time\Clock::format($batch->created_at) }} · {{ __('ui.imports.counts', ['total' => $batch->total_rows, 'errors' => $batch->error_rows]) }}</p>
                </div>
                <x-ui.badge variant="neutral">{{ __('ui.imports.status.'.$batch->status) }}</x-ui.badge>
            </x-ui.card>
        @empty
            <x-ui.card>{{ __('ui.imports.none') }}</x-ui.card>
        @endforelse
    </section>
</div>
