<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.reports.title') }}</h1>
        <p class="text-muted">{{ __('ui.reports.intro') }}</p>
    </div>

    @if (session('status'))
        <p role="status" class="rounded-lg border border-edge bg-surface-raised px-4 py-3">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <ul role="alert" class="list-disc pl-5 font-semibold text-danger">
            @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
        </ul>
    @endif

    <ul class="space-y-3">
        @forelse ($runs as $run)
            <li wire:key="run-{{ $run->id }}">
                <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $run->classGroup->displayName() }}</p>
                        <p class="text-sm text-muted">{{ $run->term->academicYear->year }} · {{ __('ui.assessments.term_number', ['number' => $run->term->number]) }} · {{ __('ui.reports.count', ['count' => $run->reports_count]) }}</p>
                    </div>
                    <a href="{{ route('reports.show', $run->id) }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.reports.open') }}</a>
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.reports.empty') }}</x-ui.card></li>
        @endforelse
    </ul>
    {{ $runs->links() }}

    @if ($canManage)
        <x-ui.card>
            <form wire:submit="generate" class="grid gap-4 sm:grid-cols-2" novalidate>
                <p class="font-semibold sm:col-span-2">{{ __('ui.reports.new') }}</p>
                <div>
                    <label for="classId" class="block text-sm font-semibold">{{ __('ui.reports.class') }}</label>
                    <select id="classId" wire:model.live="classId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">–</option>
                        @foreach ($classes as $option)<option value="{{ $option->id }}">{{ $option->displayName() }} ({{ $option->academicYear->year }})</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="termId" class="block text-sm font-semibold">{{ __('ui.reports.term') }}</label>
                    <select id="termId" wire:model.live="termId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">–</option>
                        @foreach ($terms as $option)<option value="{{ $option->id }}">{{ __('ui.assessments.term_number', ['number' => $option->number]) }}</option>@endforeach
                    </select>
                </div>
                @if ($legacy)
                    <div>
                        <label for="examId" class="block text-sm font-semibold">{{ __('ui.reports.exam') }}</label>
                        <select id="examId" wire:model="examId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                            <option value="">–</option>
                            @foreach ($exams as $option)<option value="{{ $option->id }}">{{ $option->name }}</option>@endforeach
                        </select>
                    </div>
                @endif
                <div class="sm:col-span-2"><x-ui.button type="submit" wire:loading.attr="disabled" wire:target="generate">{{ __('ui.reports.generate') }}</x-ui.button></div>
            </form>
        </x-ui.card>
    @endif

    @if ($canSign)
        <x-ui.card>
            <form wire:submit="saveImages" class="space-y-3">
                <p class="font-semibold">{{ __('ui.reports.images') }}</p>
                <p class="text-sm text-muted">{{ __('ui.reports.images_help') }}</p>
                <label class="block text-sm font-semibold" for="signature">{{ __('ui.reports.signature') }}</label>
                <input id="signature" type="file" wire:model="signature" accept=".png,.jpg,.jpeg,.webp" class="block">
                <label class="block text-sm font-semibold" for="stamp">{{ __('ui.reports.stamp') }}</label>
                <input id="stamp" type="file" wire:model="stamp" accept=".png,.jpg,.jpeg,.webp" class="block">
                <x-ui.button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="signature,stamp,saveImages">{{ __('ui.save') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</div>
