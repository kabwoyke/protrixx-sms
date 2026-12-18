<form method="POST" action="{{ route('locale.update') }}" role="group" aria-label="{{ __('ui.language.label') }}"
      class="inline-flex rounded-lg border border-edge-subtle p-0.5 no-print">
    @csrf
    @foreach (config('protrixx.locales') as $code => $name)
        @php($active = app()->getLocale() === $code)
        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" title="{{ $name }}"
                @if ($active) aria-current="true" @endif
                class="rounded-md px-2.5 py-1.5 text-sm font-semibold transition-colors {{ $active ? 'bg-action text-on-action' : 'text-muted hover:text-content' }}">
            {{ strtoupper($code) }}<span class="sr-only"> {{ $name }}</span>
        </button>
    @endforeach
</form>
