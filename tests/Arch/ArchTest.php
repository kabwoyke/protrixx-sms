<?php

declare(strict_types=1);

use Livewire\Component;

arch('application code declares strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('no debugging helpers are left in application code')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r', 'var_export'])
    ->not->toBeUsed();

arch('domain code does not depend on the web layer')
    ->expect('App\Domain')
    ->not->toUse(['App\Livewire', 'App\Http', 'Livewire']);

arch('the tenancy layer is framework plumbing, not UI')
    ->expect('App\Support\Tenancy')
    ->not->toUse(['App\Livewire', 'Livewire', 'Illuminate\Http\Request']);

arch('Livewire components extend the Livewire base component')
    ->expect('App\Livewire')
    ->toExtend(Component::class);
