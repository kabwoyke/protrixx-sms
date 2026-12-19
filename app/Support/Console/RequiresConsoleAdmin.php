<?php

declare(strict_types=1);

namespace App\Support\Console;

use App\Domain\Platform\Models\PlatformAdmin;
use Illuminate\Support\Facades\Auth;

/**
 * Every console component checks the signed-in admin itself, on mount and on every action, because
 * any client can call any public Livewire method.
 */
trait RequiresConsoleAdmin
{
    protected function admin(): PlatformAdmin
    {
        $admin = Auth::guard('platform')->user();

        abort_unless($admin instanceof PlatformAdmin && ! $admin->isDisabled() && $admin->hasTwoFactor(), 403);

        return $admin;
    }
}
