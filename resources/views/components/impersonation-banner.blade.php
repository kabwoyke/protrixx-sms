{{-- Shown on every page of a support session, cannot be dismissed, and always offers the way out. --}}
@isset($impersonation)
    <div role="status" class="sticky top-0 z-50 border-b border-danger bg-danger-soft text-danger-soft-text no-print">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-2 text-sm">
            <p class="font-semibold">
                {{ __('ui.impersonation.banner', ['user' => $impersonation->user?->name, 'admin' => $impersonation->admin?->name]) }}
                <span class="font-normal">{{ __('ui.impersonation.until', ['time' => \App\Support\Time\Clock::format($impersonation->expires_at, 'HH:mm')]) }}</span>
            </p>
            <form method="POST" action="{{ route('impersonation.exit') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-danger bg-surface-raised px-3 py-1.5 text-sm font-semibold text-content hover:bg-surface-muted">{{ __('ui.impersonation.exit') }}</button>
            </form>
        </div>
    </div>
@endisset
