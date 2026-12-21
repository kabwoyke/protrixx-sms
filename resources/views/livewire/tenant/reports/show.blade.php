<div class="mx-auto w-full max-w-4xl space-y-6" @if ($rendering > 0) wire:poll.3s @endif>
    <div class="space-y-1">
        <a href="{{ route('reports.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.reports.title') }}</a>
        <h1 class="text-2xl font-bold">{{ $run->classGroup->displayName() }}</h1>
        <p class="text-muted">{{ $run->term->academicYear->year }} · {{ __('ui.assessments.term_number', ['number' => $run->term->number]) }}@if ($run->exam) · {{ $run->exam->name }}@endif</p>
    </div>

    @if (session('status'))
        <p role="status" class="rounded-lg border border-edge bg-surface-raised px-4 py-3">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <ul role="alert" class="list-disc pl-5 font-semibold text-danger">
            @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
        </ul>
    @endif

    <x-ui.card class="space-y-3">
        <p>{{ __('ui.reports.summary', $counts) }}</p>
        <p role="status" class="text-sm text-muted">{{ __('ui.reports.progress', ['ready' => $ready, 'total' => $reports->count(), 'waiting' => $rendering, 'failed' => $failed]) }}</p>

        @if ($canSign)
            <label for="headRemark" class="block text-sm font-semibold">{{ __('ui.reports.head_remark') }}</label>
            <textarea id="headRemark" wire:model="headRemark" rows="2" maxlength="500" class="block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5"></textarea>
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="button" wire:click="sign" wire:confirm="{{ __('ui.reports.sign_warning') }}">{{ __('ui.reports.sign') }}</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="unsign">{{ __('ui.reports.unsign') }}</x-ui.button>
            </div>
        @endif

        @if ($canManage)
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button type="button" wire:click="makePdfs" wire:loading.attr="disabled" wire:target="makePdfs">{{ __($failed > 0 ? 'ui.reports.retry' : 'ui.reports.make_pdfs') }}</x-ui.button>
                @if ($reports->isNotEmpty() && $ready === $reports->count())
                    <a href="{{ route('reports.zip', $run->id) }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.reports.zip') }}</a>
                @endif
                <x-ui.button type="button" variant="secondary" wire:click="publish">{{ __('ui.reports.publish') }}</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="unpublish">{{ __('ui.reports.unpublish') }}</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="regenerate" wire:confirm="{{ __('ui.reports.regenerate_warning') }}">{{ __('ui.reports.regenerate') }}</x-ui.button>
            </div>
        @endif
    </x-ui.card>

    <ul class="space-y-3">
        @forelse ($reports as $report)
            <li wire:key="report-{{ $report->id }}">
                <x-ui.card class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $report->learner->fullName() }}</p>
                            <p class="text-sm text-muted">{{ $report->learner->admission_no }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-ui.badge variant="neutral">{{ __('ui.reports.status.'.$report->status->value) }}</x-ui.badge>
                            @if ($report->render_status === 'failed')<x-ui.badge variant="neutral">{{ __('ui.reports.failed') }}</x-ui.badge>@endif
                            <a href="{{ route('reports.card', $report->id) }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.reports.view') }}</a>
                        </div>
                    </div>
                    @if ($canPrepare && in_array($report->status->value, ['draft', 'remarked'], true))
                        <label for="remark-{{ $report->id }}" class="block text-sm font-semibold">{{ __('ui.reports.remark') }}</label>
                        <textarea id="remark-{{ $report->id }}" wire:model="remarks.{{ $report->id }}" rows="2" maxlength="1000" class="block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5"></textarea>
                        <x-ui.button type="button" variant="secondary" wire:click="saveRemark('{{ $report->id }}')">{{ __('ui.save') }}</x-ui.button>
                    @elseif ($report->snapshot['comment'] ?? null)
                        <p class="text-sm">{{ $report->snapshot['comment'] }}</p>
                    @endif
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.reports.empty') }}</x-ui.card></li>
        @endforelse
    </ul>
</div>
