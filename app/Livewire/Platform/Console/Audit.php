<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Console;

use App\Domain\Audit\Actions\QueryAuditLog;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Support\Console\RequiresConsoleAdmin;
use App\Support\Tenancy\CrossTenant;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** The audit trail across every school, plus platform-level actions that belong to none. */
#[Layout('layouts.console')]
class Audit extends Component
{
    use RequiresConsoleAdmin;
    use WithPagination;

    #[Url(except: '')]
    public string $action = '';

    #[Url(except: '')]
    public string $school = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function mount(): void
    {
        $this->admin();
    }

    public function updating(string $property): void
    {
        $this->resetPage();
    }

    public function render(QueryAuditLog $query): View
    {
        $this->admin();

        $rows = $query->handle($this->action, $this->from, $this->to, null, CrossTenant::auditLogs())
            ->when($this->school === 'platform', fn ($q) => $q->whereNull('tenant_id'))
            ->when($this->school !== '' && $this->school !== 'platform', fn ($q) => $q->where('tenant_id', $this->school))
            ->paginate(25);

        $schools = Tenant::query()->orderBy('name')->pluck('name', 'id');
        $items = $rows->getCollection();

        return view('livewire.platform.console.audit', [
            'rows' => $rows,
            'schools' => $schools,
            'adminNames' => PlatformAdmin::query()->whereIn('id', $items->where('actor_type', 'platform_admin')->pluck('actor_id')->filter()->all())->pluck('name', 'id'),
            'userNames' => User::query()->whereIn('id', $items->where('actor_type', 'user')->pluck('actor_id')->filter()->all())->pluck('name', 'id'),
        ])->title(__('ui.console.audit.title'));
    }
}
