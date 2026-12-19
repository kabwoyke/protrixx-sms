<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Audit;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\QueryAuditLog;
use App\Domain\Audit\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $action = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function mount(): void
    {
        abort_unless(Gate::allows(PermissionCatalogue::AUDIT_VIEW), 403);
    }

    public function updating(string $property): void
    {
        $this->resetPage();
    }

    public function render(QueryAuditLog $query): View
    {
        abort_unless(Gate::allows(PermissionCatalogue::AUDIT_VIEW), 403);

        $rows = $query->handle($this->action, $this->from, $this->to)->paginate(25);
        $actorIds = $rows->getCollection()->pluck('actor_id')->filter()->unique()->all();
        $names = User::query()->whereIn('id', $actorIds)->pluck('name', 'id');

        return view('livewire.tenant.audit.index', [
            'rows' => $rows,
            'names' => $names,
            'canExport' => Gate::allows(PermissionCatalogue::AUDIT_EXPORT),
        ])->title(__('ui.audit.title'));
    }

    /**
     * @param  Collection<string, string>  $names
     */
    public function label(AuditLog $row, Collection $names): string
    {
        return $row->actor_type === 'system' ? __('ui.audit.system') : (string) ($names[$row->actor_id] ?? __('ui.audit.unknown_actor'));
    }
}
