<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Platform\SupportSession;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When a school turns on "require two-step verification for administrators", anyone who holds an
 * administrative ability must have it set up before using the school; until then they are sent
 * to the security page. Pages needed to finish the set-up (and signing out) stay reachable.
 */
final class RequireTwoFactorForAdmins
{
    private const ADMIN_ABILITIES = [PermissionCatalogue::ROLES_MANAGE, PermissionCatalogue::SETTINGS_MANAGE, PermissionCatalogue::MEMBERS_MANAGE];

    public function __construct(private readonly TenantSettings $settings, private readonly TwoFactor $twoFactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user === null
            || $request->routeIs('account.security', 'logout', 'impersonation.exit', 'livewire.*')
            || SupportSession::active()
            || ! $this->settings->bool(SettingCatalogue::REQUIRE_TWO_FACTOR_FOR_ADMINS)
            || ! $this->holdsAdminAbility($user)
            || $this->twoFactor->isEnabled($user)) {
            return $next($request);
        }

        return redirect()->route('account.security')->with('status', __('ui.account.security.two_factor_required'));
    }

    private function holdsAdminAbility(User $user): bool
    {
        foreach (self::ADMIN_ABILITIES as $ability) {
            if ($user->can($ability)) {
                return true;
            }
        }

        return false;
    }
}
