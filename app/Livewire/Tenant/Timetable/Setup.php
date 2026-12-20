<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Timetable;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\School\Models\Term;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use App\Domain\Timetable\Actions\SavePeriod;
use App\Domain\Timetable\Actions\SaveRoom;
use App\Domain\Timetable\Models\Period;
use App\Domain\Timetable\Models\Room;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The school day of a term, the rooms, and which days of the week are taught. */
#[Layout('layouts.app')]
class Setup extends Component
{
    #[Url]
    public string $term = '';

    public string $name = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public bool $isBreak = false;

    public string $copyFrom = '';

    public string $roomName = '';

    public string $days = '';

    public function mount(TenantSettings $settings): void
    {
        $this->ensureManage();
        $this->term = Term::query()->find($this->term)->id ?? Term::query()->orderByDesc('starts_on')->value('id') ?? '';
        $this->days = (string) $settings->get(SettingCatalogue::TIMETABLE_DAYS);
    }

    public function addPeriod(SavePeriod $save): void
    {
        $this->resetErrorBag();
        $save->handle($this->selectedTerm(), ['name' => trim($this->name), 'starts_at' => $this->startsAt, 'ends_at' => $this->endsAt, 'is_break' => $this->isBreak]);
        $this->reset('name', 'startsAt', 'endsAt', 'isBreak');
    }

    public function deletePeriod(string $periodId, SavePeriod $save): void
    {
        $this->resetErrorBag();
        $save->delete(Period::query()->findOrFail($periodId));
    }

    public function copy(SavePeriod $save): void
    {
        $this->resetErrorBag();
        $save->copy(Term::query()->findOrFail($this->copyFrom), $this->selectedTerm());
    }

    public function addRoom(SaveRoom $save): void
    {
        $this->resetErrorBag();
        $save->handle($this->roomName);
        $this->reset('roomName');
    }

    public function setRoomActive(string $roomId, bool $active, SaveRoom $save): void
    {
        $save->setActive(Room::query()->findOrFail($roomId), $active);
    }

    public function saveDays(SetTenantSetting $set): void
    {
        $this->ensureManage();
        $this->resetErrorBag();
        $set->handle(SettingCatalogue::TIMETABLE_DAYS, $this->days);
    }

    public function render(): View
    {
        $this->ensureManage();

        return view('livewire.tenant.timetable.setup', [
            'terms' => Term::query()->with('academicYear')->orderByDesc('starts_on')->get(),
            'periods' => Period::query()->where('term_id', $this->term)->orderBy('starts_at')->get(),
            'rooms' => Room::query()->orderBy('name')->get(),
        ])->title(__('ui.timetable.setup'));
    }

    private function selectedTerm(): Term
    {
        return Term::query()->findOrFail($this->term);
    }

    private function ensureManage(): void
    {
        abort_unless(Gate::allows(P::TIMETABLE_MANAGE), 403);
    }
}
