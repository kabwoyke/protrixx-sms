<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Console;

use App\Domain\Platform\Actions\CreateSchool;
use App\Domain\Platform\Models\Tenant;
use App\Support\Console\RequiresConsoleAdmin;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.console')]
class Dashboard extends Component
{
    use RequiresConsoleAdmin;
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public bool $creating = false;

    public string $name = '';

    public string $slug = '';

    public string $principal_name = '';

    public string $principal_email = '';

    /** Shown once after a school is created; never stored. */
    public ?string $setupUrl = null;

    public ?string $createdName = null;

    public function mount(): void
    {
        $this->admin();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(CreateSchool $create): void
    {
        $result = $create->handle($this->admin(), $this->name, $this->slug, $this->principal_name, $this->principal_email);

        $this->setupUrl = $result['setup_url'];
        $this->createdName = $result['school']->name;
        $this->reset('name', 'slug', 'principal_name', 'principal_email', 'creating');
    }

    public function dismissSetupLink(): void
    {
        $this->admin();
        $this->reset('setupUrl', 'createdName');
    }

    public function render(): View
    {
        $this->admin();

        $term = trim($this->search);
        $schools = Tenant::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($term, '\\%_').'%')->orWhere('slug', 'like', '%'.addcslashes($term, '\\%_').'%')))
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.platform.console.dashboard', ['schools' => $schools])->title(__('ui.console.dashboard.title'));
    }
}
