@props(['mobile' => false])

@php
    $school = \App\Domain\Platform\Models\Tenant::current();
    $items = \App\Support\Navigation\StaffNavigation::for(auth()->user(), $school);
@endphp

@foreach ($items as $item)
    <x-nav-link :href="route($item['route'])" :icon="$item['icon']" :class="$mobile ? 'w-full' : ''">{{ __('ui.nav.'.$item['key']) }}</x-nav-link>
@endforeach
