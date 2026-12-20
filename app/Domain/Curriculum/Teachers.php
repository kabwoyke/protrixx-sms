<?php

declare(strict_types=1);

namespace App\Domain\Curriculum;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Platform\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Who can be given lessons: active members of the school whose role includes teaching. */
final class Teachers
{
    /** @return Builder<SchoolMembership> */
    public function query(): Builder
    {
        $ids = User::permission(PermissionCatalogue::DASHBOARD_TEACHING)->pluck('id');

        return SchoolMembership::query()->where('status', 'active')->whereIn('user_id', $ids);
    }

    /** @return Collection<int, SchoolMembership> sorted by name */
    public function all(): Collection
    {
        return $this->query()->with('user')->get()->sortBy(fn (SchoolMembership $m): string => mb_strtolower($m->user->name ?? ''))->values();
    }
}
