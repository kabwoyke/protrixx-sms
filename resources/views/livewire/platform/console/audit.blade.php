<div class="space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.console.audit.title') }}</h1>
        <p class="text-muted">{{ __('ui.console.audit.intro') }}</p>
    </div>

    <x-ui.card class="grid gap-4 sm:grid-cols-4">
        <div>
            <label for="school" class="block text-sm font-semibold">{{ __('ui.console.audit.school') }}</label>
            <select id="school" wire:model.live="school" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5 text-base text-content focus:outline-2 focus:outline-offset-2 focus:outline-focus">
                <option value="">{{ __('ui.console.audit.all') }}</option>
                <option value="platform">{{ __('ui.console.audit.platform_only') }}</option>
                @foreach ($schools as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.field name="action" :label="__('ui.audit.filter_action')" :hint="__('ui.audit.filter_action_hint')" wire:model.live.debounce.400ms="action" />
        <x-ui.field name="from" type="date" :label="__('ui.audit.from')" wire:model.live="from" />
        <x-ui.field name="to" type="date" :label="__('ui.audit.to')" wire:model.live="to" />
    </x-ui.card>

    @if ($rows->isEmpty())
        <x-ui.card class="text-center text-muted">{{ __('ui.audit.empty') }}</x-ui.card>
    @else
        <div class="overflow-x-auto rounded-2xl border border-edge-subtle bg-surface-raised">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">{{ __('ui.console.audit.title') }}</caption>
                <thead class="border-b border-edge-subtle bg-surface-muted text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.audit.col_time') }}</th>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.console.audit.school') }}</th>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.audit.col_who') }}</th>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.audit.col_action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-edge-subtle">
                    @foreach ($rows as $row)
                        <tr wire:key="audit-{{ $row->id }}">
                            <td class="whitespace-nowrap px-4 py-3">{{ \App\Support\Time\Clock::format($row->created_at) }}</td>
                            <td class="px-4 py-3 text-muted">{{ $row->tenant_id ? ($schools[$row->tenant_id] ?? '—') : __('ui.console.audit.platform_only') }}</td>
                            <td class="px-4 py-3">
                                @if ($row->actor_type === 'platform_admin')
                                    {{ $adminNames[$row->actor_id] ?? __('ui.audit.unknown_actor') }} <x-ui.badge variant="neutral">{{ __('ui.console.audit.protrixx') }}</x-ui.badge>
                                @elseif ($row->actor_type === 'user')
                                    {{ $userNames[$row->actor_id] ?? __('ui.audit.unknown_actor') }}
                                    @if ($row->impersonator_id)
                                        <x-ui.badge variant="neutral">{{ __('ui.audit.by_support') }}: {{ \App\Domain\Platform\Models\PlatformAdmin::query()->whereKey($row->impersonator_id)->value('name') }}</x-ui.badge>
                                    @endif
                                @else
                                    {{ __('ui.audit.system') }}
                                @endif
                            </td>
                            <td class="px-4 py-3"><code class="text-xs">{{ $row->action }}</code></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $rows->links() }}
    @endif
</div>
