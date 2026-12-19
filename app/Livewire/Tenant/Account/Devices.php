<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Account;

use App\Domain\Identity\Actions\EndOtherSessions;
use App\Domain\Identity\Support\DeviceLabel;
use App\Models\UserSession;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Lists the signed-in person's own devices and lets them sign any of them out. */
#[Layout('layouts.app')]
class Devices extends Component
{
    public function revoke(string $handle, EndOtherSessions $sessions): void
    {
        $user = Auth::guard('web')->user();
        abort_if($user === null, 403);

        $target = UserSession::query()->where('user_id', $user->id)->get()
            ->first(fn (UserSession $s): bool => hash_equals(DeviceLabel::handle($s->id), $handle) && $s->id !== session()->getId());

        if ($target !== null) {
            $sessions->one($user, $target->id);
        }
    }

    public function revokeOthers(EndOtherSessions $sessions): void
    {
        $user = Auth::guard('web')->user();
        abort_if($user === null, 403);

        $sessions->exceptCurrent($user, session()->getId());
    }

    public function render(): View
    {
        $user = Auth::guard('web')->user();
        abort_if($user === null, 403);

        $devices = UserSession::query()->where('user_id', $user->id)->orderByDesc('last_activity')->get()
            ->map(fn (UserSession $s): array => [
                'handle' => DeviceLabel::handle($s->id),
                'label' => DeviceLabel::from($s->user_agent),
                'ip' => $s->ip_address,
                'last_active' => CarbonImmutable::createFromTimestamp($s->last_activity),
                'current' => $s->id === session()->getId(),
            ]);

        return view('livewire.tenant.account.devices', ['devices' => $devices])->title(__('ui.account.devices.title'));
    }
}
