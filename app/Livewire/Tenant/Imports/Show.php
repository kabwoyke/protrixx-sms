<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Imports;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Imports\Actions\CommitLearnerImport;
use App\Domain\Imports\Actions\RollbackImport;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportRow;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithPagination;

    #[Locked]
    public string $batchId = '';

    public function mount(ImportBatch $batch): void
    {
        abort_unless(Gate::allows(P::IMPORTS_RUN), 403);
        $this->batchId = $batch->id;
    }

    public function commit(CommitLearnerImport $commit): void
    {
        $commit->handle($this->batch());
        $this->resetPage();
    }

    public function rollback(RollbackImport $rollback): void
    {
        $rollback->handle($this->batch());
    }

    public function render(): View
    {
        abort_unless(Gate::allows(P::IMPORTS_RUN), 403);
        $batch = $this->batch();

        return view('livewire.tenant.imports.show', [
            'batch' => $batch,
            'problems' => ImportRow::query()->where('import_batch_id', $batch->id)->whereNotNull('errors')->orderBy('row_number')->paginate(50),
        ])->title($batch->original_name);
    }

    private function batch(): ImportBatch
    {
        return ImportBatch::query()->findOrFail($this->batchId);
    }
}
