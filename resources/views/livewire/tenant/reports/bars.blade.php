{{-- Mean marks out of 100: one measure, so one colour, with every value written out. --}}
<x-ui.card class="space-y-2">
    <h2 class="text-lg font-bold">{{ $heading }}</h2>
    @if ($rows === [])
        <p class="text-muted">{{ __('ui.analytics.none') }}</p>
    @else
        <table class="w-full text-sm">
            <thead class="sr-only">
                <tr><th>{{ __('ui.analytics.group') }}</th><th>{{ __('ui.analytics.mean') }}</th><th>{{ __('ui.analytics.count') }}</th></tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="border-t border-edge-subtle">
                        <th scope="row" class="w-2/5 py-1 pr-2 text-left font-medium">{{ $row['label'] }}</th>
                        <td class="py-1 pr-2">
                            <div class="flex items-center gap-2">
                                <div class="h-3 flex-1" aria-hidden="true"><div class="h-3 rounded-r bg-action" style="width: {{ min(100, max(0, (float) $row['mean'])) }}%"></div></div>
                                <span class="w-14 text-right font-semibold">{{ $row['mean'] }}</span>
                            </div>
                        </td>
                        <td class="py-1 text-right text-muted">{{ $row['count'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-ui.card>
