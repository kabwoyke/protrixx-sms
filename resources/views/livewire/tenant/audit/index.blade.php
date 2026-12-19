<div class="mx-auto w-full max-w-5xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.audit.title') }}</h1>
            <p class="text-muted">{{ __('ui.audit.intro') }}</p>
        </div>
        @if ($canExport)
            <x-ui.button variant="secondary" :href="route('audit.export', array_filter(['action' => $action, 'from' => $from, 'to' => $to]))">{{ __('ui.audit.export') }}</x-ui.button>
        @endif
    </div>

    <x-ui.card class="grid gap-4 sm:grid-cols-3">
        <x-ui.field name="action" :label="__('ui.audit.filter_action')" :hint="__('ui.audit.filter_action_hint')" wire:model.live.debounce.400ms="action" />
        <x-ui.field name="from" type="date" :label="__('ui.audit.from')" wire:model.live="from" />
        <x-ui.field name="to" type="date" :label="__('ui.audit.to')" wire:model.live="to" />
    </x-ui.card>

    @if ($rows->isEmpty())
        <x-ui.card class="text-center text-muted">{{ __('ui.audit.empty') }}</x-ui.card>
    @else
        <div class="overflow-x-auto rounded-2xl border border-edge-subtle bg-surface-raised">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">{{ __('ui.audit.title') }}</caption>
                <thead class="border-b border-edge-subtle bg-surface-muted text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.audit.col_time') }}</th>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.audit.col_who') }}</th>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.audit.col_action') }}</th>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.audit.col_ip') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-edge-subtle">
                    @foreach ($rows as $row)
                        <tr wire:key="audit-{{ $row->id }}">
                            <td class="whitespace-nowrap px-4 py-3">{{ \App\Support\Time\Clock::format($row->created_at) }}</td>
                            <td class="px-4 py-3">
                                {{ $this->label($row, $names) }}
                                @if ($row->impersonator_id)
                                    <x-ui.badge variant="neutral">{{ __('ui.audit.by_support') }}</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3"><code class="text-xs">{{ $row->action }}</code></td>
                            <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $row->ip }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $rows->links() }}
    @endif
</div>
