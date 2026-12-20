<?php

declare(strict_types=1);

namespace App\Domain\Timetable\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Timetable\Models\Room;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Rooms are switched off rather than deleted: old timetables still name them. */
final class SaveRoom
{
    public function handle(string $name, ?Room $room = null): Room
    {
        Gate::authorize(PermissionCatalogue::TIMETABLE_MANAGE);

        $data = Validator::make(['room' => trim($name)], [
            'room' => ['required', 'string', 'max:60', Rule::unique('rooms', 'name')->where('tenant_id', Tenancy::current())->ignore($room?->id)],
        ])->validate();

        $room ??= new Room;
        $room->fill(['name' => $data['room']])->save();

        return $room;
    }

    public function setActive(Room $room, bool $active): void
    {
        Gate::authorize(PermissionCatalogue::TIMETABLE_MANAGE);

        $room->fill(['is_active' => $active])->save();
    }
}
