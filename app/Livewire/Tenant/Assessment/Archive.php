<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Actions\ImportArchiveResults;
use App\Domain\Assessment\Actions\RollbackArchiveImport;
use App\Domain\Assessment\Models\ArchiveBatch;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Archive extends Component
{
    use WithFileUploads;
    use WithPagination;

    public ?TemporaryUploadedFile $file = null;

    /** @var array<string, mixed> shown only */
    public array $report = [];

    public function mount(): void
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);
    }

    public function updatedFile(): void
    {
        $this->reset('report');
    }

    public function check(ImportArchiveResults $import): void
    {
        $this->run($import, true);
    }

    public function import(ImportArchiveResults $import): void
    {
        $this->run($import, false);
    }

    public function rollback(string $batchId, RollbackArchiveImport $rollback): void
    {
        $this->resetErrorBag();
        $rollback->handle(ArchiveBatch::query()->whereKey($batchId)->firstOrFail());
        $this->reset('report');
    }

    public function render(): View
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);

        return view('livewire.tenant.assessment.archive', [
            'batches' => ArchiveBatch::query()->orderByDesc('created_at')->orderByDesc('id')->paginate(20),
        ])->title(__('ui.archive.title'));
    }

    private function run(ImportArchiveResults $import, bool $dryRun): void
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);
        $this->resetErrorBag();
        $this->validate(['file' => ['required']]);
        if ($this->file === null) {
            return;
        }

        $this->report = $import->handle($this->file, $dryRun);
    }
}
