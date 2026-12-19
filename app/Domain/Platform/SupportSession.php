<?php

declare(strict_types=1);

namespace App\Domain\Platform;

use Illuminate\Support\Facades\Context;

/**
 * Whether the current request is a Protrixx support session acting as a school user. Sensitive
 * personal actions call forbid(): support may help a school, but never change someone's password,
 * two-step verification or devices.
 */
final class SupportSession
{
    public static function active(): bool
    {
        return is_string(Context::get('impersonator_id'));
    }

    public static function forbid(): void
    {
        abort_if(self::active(), 403, __('ui.impersonation.forbidden'));
    }
}
