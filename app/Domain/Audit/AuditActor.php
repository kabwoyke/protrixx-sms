<?php

declare(strict_types=1);

namespace App\Domain\Audit;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;

/**
 * Who is acting, for an audit row. Resolved in one place so that impersonation (Phase 1, task 8)
 * only has to change this class: while a Protrixx admin impersonates, the actor is the school
 * user they act as and impersonator_id is the real person.
 */
final readonly class AuditActor
{
    public const USER = 'user';

    public const PLATFORM_ADMIN = 'platform_admin';

    public const SYSTEM = 'system';

    public function __construct(public string $type, public ?string $id, public ?string $impersonatorId = null) {}

    public static function system(): self
    {
        return new self(self::SYSTEM, null);
    }

    public static function platformAdmin(string $id): self
    {
        return new self(self::PLATFORM_ADMIN, $id);
    }

    public static function user(string $id): self
    {
        return new self(self::USER, $id, self::currentImpersonator());
    }

    /** The signed-in school user if there is one, otherwise the system. */
    public static function current(): self
    {
        $id = Auth::guard('web')->id();

        return is_string($id) ? self::user($id) : self::system();
    }

    private static function currentImpersonator(): ?string
    {
        $id = Context::get('impersonator_id');

        return is_string($id) ? $id : null;
    }
}
