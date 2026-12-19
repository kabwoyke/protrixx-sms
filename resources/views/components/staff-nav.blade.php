@props(['mobile' => false])

@php
    $school = \App\Domain\Platform\Models\Tenant::current();
    $items = collect(\App\Support\Navigation\StaffNavigation::for(auth()->user(), $school));
    // The bar only has room for the daily screens; the rest sit under "More". The mobile menu lists everything.
    [$main, $more] = $items->partition(fn (array $item): bool => $mobile || in_array($item['key'], ['home', 'onboarding', 'learners', 'admissions', 'classes'], true));
    $moreActive = $more->contains(fn (array $item): bool => request()->routeIs(\Illuminate\Support\Str::before($item['route'], '.').'.*'));
@endphp

@foreach ($main as $item)
    <x-nav-link :href="route($item['route'])" :icon="$item['icon']" :class="$mobile ? 'w-full' : '[&>svg]:hidden xl:[&>svg]:block'">{{ __('ui.nav.'.$item['key']) }}</x-nav-link>
@endforeach

@if ($more->isNotEmpty())
    <div x-data="{ more: false }" x-on:keydown.escape.window="more = false" x-on:click.outside="more = false" class="relative">
        <button type="button" x-on:click="more = !more" x-bind:aria-expanded="more.toString()" aria-haspopup="true"
                @class(['inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition-colors hover:bg-surface-muted hover:text-content', 'bg-surface-muted font-semibold text-content' => $moreActive, 'text-muted' => ! $moreActive])>
            {{ __('ui.nav.more') }}
            <x-icon name="chevron-down" class="size-4" />
        </button>
        <div x-show="more" x-cloak x-transition.opacity.duration.100ms
             class="absolute left-0 mt-2 flex w-56 flex-col rounded-xl border border-edge-subtle bg-surface-raised p-2 shadow-lg">
            @foreach ($more as $item)
                <x-nav-link :href="route($item['route'])" :icon="$item['icon']" class="w-full">{{ __('ui.nav.'.$item['key']) }}</x-nav-link>
            @endforeach
        </div>
    </div>
@endif
