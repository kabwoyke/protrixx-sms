<?php

declare(strict_types=1);

namespace App\Livewire\Platform;

use App\Domain\Platform\Models\TenancyProbe;
use App\Support\Tenancy\Tenancy;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Phase 0 harness: the reference for a tenant-safe Livewire component. Not routed; removed in
 * Phase 1 with the probe model. Phase 1 adds the Policy checks real components need.
 */
class TenancyProbes extends Component
{
    /** The tenant this component instance was created for. Locked: the browser cannot change it. */
    #[Locked]
    public string $tenantId = '';

    public string $title = '';

    public function mount(): void
    {
        $this->tenantId = Tenancy::id();
    }

    public function add(): void
    {
        $this->assertSameTenant();

        $validated = $this->validate(['title' => ['required', 'string', 'max:120']]);

        TenancyProbe::query()->create(['title' => $validated['title']]);

        $this->reset('title');
        unset($this->probes);
    }

    public function remove(string $probeId): void
    {
        $this->assertSameTenant();

        // The global scope makes another tenant's id behave exactly like a missing one.
        TenancyProbe::query()->findOrFail($probeId)->delete();

        unset($this->probes);
    }

    /**
     * @return Collection<int, TenancyProbe>
     */
    #[Computed]
    public function probes(): Collection
    {
        $this->assertSameTenant();

        return TenancyProbe::query()->orderBy('title')->get();
    }

    public function render(): View
    {
        return view('livewire.platform.tenancy-probes');
    }

    /** A snapshot made for one school must never be acted on under another school's session. */
    private function assertSameTenant(): void
    {
        abort_unless($this->tenantId === Tenancy::id(), 403);
    }
}
