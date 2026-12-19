<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\SupportSession;
use Illuminate\Support\Facades\DB;

/**
 * Suspends or reactivates someone's access to this school. The membership model is audited, so
 * the change is recorded; the guard stops a school suspending its last role manager.
 */
final class SetMembershipStatus
{
    public function __construct(private readonly EnsureRolesStayManageable $guard) {}

    public function handle(SchoolMembership $membership, string $status): void
    {
        SupportSession::forbid();

        DB::transaction(function () use ($membership, $status): void {
            $hadManager = $this->guard->hasManager();
            $membership->update(['status' => $status]);
            $this->guard->handle($hadManager);
        });
    }
}
