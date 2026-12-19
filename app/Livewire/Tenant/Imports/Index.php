<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Imports;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Imports\Actions\CheckLearnerImport;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;

    public string $academicYearId = '';

    public ?TemporaryUploadedFile $file = null;

    public function mount(): void
    {
        abort_unless(Gate::allows(P::IMPORTS_RUN), 403);
        $this->academicYearId = (string) AcademicYear::query()->orderByDesc('year')->value('id');
    }

    public function check(CheckLearnerImport $check): void
    {
        abort_unless(Gate::allows(P::IMPORTS_RUN), 403);
        $this->validate(['file' => ['required']]);
        if ($this->file === null) {
            return;
        }

        $batch = $check->handle($this->file, $this->academicYearId ?: null);
        $this->redirectRoute('imports.show', $batch, navigate: true);
    }

    public function render(): View
    {
        abort_unless(Gate::allows(P::IMPORTS_RUN), 403);

        return view('livewire.tenant.imports.index', [
            'years' => AcademicYear::query()->orderByDesc('year')->get(),
            'batches' => ImportBatch::query()->latest()->orderByDesc('id')->limit(20)->get(),
            'canExport' => Gate::allows(P::LEARNERS_VIEW),
        ])->title(__('ui.imports.title'));
    }
}
