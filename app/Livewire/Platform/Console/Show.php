<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Console;

use App\Domain\Audit\AuditActor;
use App\Domain\Platform\Actions\ChangeSchoolStatus;
use App\Domain\Platform\Actions\StartImpersonation;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Settings\Features;
use App\Support\Console\RequiresConsoleAdmin;
use App\Support\Tenancy\Tenancy;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.console')]
class Show extends Component
{
    use RequiresConsoleAdmin;

    #[Locked]
    public string $tenantId = '';

    public string $suspendReason = '';

    public string $impersonateReason = '';

    public ?string $impersonating = null;

    public function mount(string $tenant): void
    {
        $this->admin();
        $this->tenantId = Tenant::query()->findOrFail($tenant)->id;
    }

    public function suspend(ChangeSchoolStatus $status): void
    {
        $status->suspend($this->admin(), $this->school(), $this->suspendReason);
        $this->reset('suspendReason');
    }

    public function reactivate(ChangeSchoolStatus $status): void
    {
        $status->reactivate($this->admin(), $this->school());
    }

    public function setFeature(string $flag, bool $enabled): void
    {
        $admin = $this->admin();
        abort_unless(in_array($flag, Features::all(), true), 422);

        Features::set($this->school()->id, $flag, $enabled, AuditActor::platformAdmin($admin->id));
    }

    public function chooseUser(string $userId): void
    {
        $this->admin();
        $this->impersonating = $userId;
        $this->impersonateReason = '';
        $this->resetErrorBag();
    }

    public function startImpersonation(StartImpersonation $start): void
    {
        $url = $start->handle($this->admin(), $this->school(), (string) $this->impersonating, $this->impersonateReason);

        $this->redirect($url);
    }

    public function render(): View
    {
        $this->admin();
        $school = $this->school();

        $members = Tenancy::run($school->id, fn () => SchoolMembership::query()->with('user:id,name,email')->get()
            ->map(fn (SchoolMembership $m): array => ['id' => (string) $m->user_id, 'name' => (string) $m->user?->name, 'email' => $m->user?->email, 'status' => (string) $m->status])
            ->sortBy('name')->values()->all());

        return view('livewire.platform.console.show', [
            'school' => $school,
            'members' => $members,
            'features' => Tenancy::run($school->id, fn () => Features::forCurrentSchool()),
            'host' => $school->host(),
        ])->title($school->name);
    }

    private function school(): Tenant
    {
        return Tenant::query()->findOrFail($this->tenantId);
    }
}
