<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Actions\CloneSchemeTemplate;
use App\Domain\Assessment\Actions\DeleteSchemeDraft;
use App\Domain\Assessment\Actions\PublishScheme;
use App\Domain\Assessment\Actions\SaveSchemeDraft;
use App\Domain\Assessment\Actions\StartSchemeVersion;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\SchemeTemplates;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Schemes extends Component
{
    public string $template = '';

    public string $newName = '';

    /** The draft being edited. */
    #[Locked]
    public ?string $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $confirmed = false;

    public function mount(): void
    {
        $this->ensureView();
    }

    public function create(CloneSchemeTemplate $clone): void
    {
        $this->resetErrorBag();
        $scheme = $clone->handle($this->template, $this->newName);
        $this->reset('template', 'newName');
        $this->open($scheme);
    }

    public function edit(string $schemeId): void
    {
        abort_unless(Gate::allows(P::GRADING_MANAGE), 403);
        $this->open($this->scheme($schemeId));
    }

    public function newVersion(string $schemeId, StartSchemeVersion $start): void
    {
        $this->open($start->handle($this->scheme($schemeId)));
    }

    public function addCompulsory(): void
    {
        $this->form['compulsory'][] = [];
    }

    public function removeCompulsory(int $index): void
    {
        unset($this->form['compulsory'][$index]);
        $this->form['compulsory'] = array_values($this->form['compulsory']);
    }

    public function save(SaveSchemeDraft $save): void
    {
        $this->resetErrorBag();
        $save->handle($this->scheme((string) $this->editingId), $this->form);
        session()->flash('status', __('ui.grading.saved'));
    }

    public function publish(SaveSchemeDraft $save, PublishScheme $publish): void
    {
        $this->resetErrorBag();
        $scheme = $save->handle($this->scheme((string) $this->editingId), $this->form);
        $publish->handle($scheme, $this->confirmed);
        $this->close();
        session()->flash('status', __('ui.grading.published_now'));
    }

    public function delete(DeleteSchemeDraft $delete): void
    {
        $delete->handle($this->scheme((string) $this->editingId));
        $this->close();
    }

    public function close(): void
    {
        $this->reset('editingId', 'form', 'confirmed');
        $this->resetErrorBag();
    }

    public function render(SchemeTemplates $templates): View
    {
        $this->ensureView();

        return view('livewire.tenant.assessment.schemes', [
            'templates' => $templates->all(),
            'families' => GradingScheme::query()->orderBy('name')->orderByDesc('version')->get()->groupBy('family_id'),
            'editing' => $this->editingId === null ? null : $this->scheme($this->editingId),
            'canManage' => Gate::allows(P::GRADING_MANAGE),
        ])->title(__('ui.grading.title'));
    }

    private function open(GradingScheme $scheme): void
    {
        $this->close();
        if ($scheme->isPublished()) {
            return;
        }

        $definition = $scheme->definition;
        $this->editingId = $scheme->id;
        $this->form = [
            'name' => $scheme->name,
            'mode' => $definition['rounding']['mode'],
            'decimals' => $definition['rounding']['decimals'],
            'aggregation' => $definition['aggregation']['type'] ?? 'none',
            'best_n' => $definition['aggregation']['n'] ?? 1,
            'bands' => array_map(fn (array $band): array => [
                'label' => $band['label'], 'min' => $band['min'], 'max' => $band['max'], 'points' => $band['points'],
            ], $definition['bands']),
            'weighting' => array_column($definition['weighting'] ?? [], 'percent'),
        ];

        if (isset($definition['mean_grade'])) {
            $this->form['compulsory'] = array_column($definition['mean_grade']['compulsory'], 'any_of');
            $this->form['others'] = $definition['mean_grade']['others'];
            $this->form['mean_rounding'] = $definition['mean_grade']['rounding'];
        }
    }

    private function scheme(string $id): GradingScheme
    {
        return GradingScheme::query()->whereKey($id)->firstOrFail();
    }

    private function ensureView(): void
    {
        abort_unless(Gate::any([P::CURRICULUM_VIEW, P::GRADING_MANAGE]), 403);
    }
}
