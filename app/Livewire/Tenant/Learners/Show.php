<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Learners;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Actions\LearnerResults;
use App\Domain\Learners\Actions\DeleteLearnerDocument;
use App\Domain\Learners\Actions\SaveGuardian;
use App\Domain\Learners\Actions\SaveMedicalNote;
use App\Domain\Learners\Actions\UnlinkGuardian;
use App\Domain\Learners\Actions\UploadLearnerDocument;
use App\Domain\Learners\Actions\ViewMedicalNote;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Learners\VisibleLearners;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $learnerId = '';

    #[Locked]
    public ?string $editingLinkId = null;

    /** Set only by revealMedical(), which checks the ability and writes the access log. */
    #[Locked]
    public bool $medicalRevealed = false;

    public string $medicalDraft = '';

    public bool $showGuardianForm = false;

    public string $g_name = '';

    public string $g_phone = '';

    public string $g_email = '';

    public string $g_language = 'en';

    public string $g_relationship = 'mother';

    public bool $g_payer = false;

    public bool $g_emergency = false;

    public string $docType = 'other';

    public ?TemporaryUploadedFile $upload = null;

    public function mount(Learner $learner): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
        $this->learnerId = $learner->id;
        $this->learner();
    }

    public function newGuardian(): void
    {
        $this->ensure(P::GUARDIANS_MANAGE);
        $this->reset('g_name', 'g_phone', 'g_email', 'g_payer', 'g_emergency', 'editingLinkId');
        $this->g_relationship = 'mother';
        $this->showGuardianForm = true;
    }

    public function editGuardian(string $linkId): void
    {
        $this->ensure(P::GUARDIANS_MANAGE);
        $link = LearnerGuardian::query()->where('learner_id', $this->learnerId)->with('guardian')->findOrFail($linkId);
        $this->editingLinkId = $link->id;
        $this->fill([
            'g_name' => $link->guardian->name, 'g_phone' => (string) $link->guardian->phone, 'g_email' => (string) $link->guardian->email,
            'g_language' => $link->guardian->preferred_language, 'g_relationship' => $link->relationship,
            'g_payer' => $link->is_primary_payer, 'g_emergency' => $link->is_emergency_contact,
        ]);
        $this->showGuardianForm = true;
    }

    public function saveGuardian(SaveGuardian $save): void
    {
        $this->ensure(P::GUARDIANS_MANAGE);
        $link = $this->editingLinkId === null ? null : LearnerGuardian::query()->where('learner_id', $this->learnerId)->findOrFail($this->editingLinkId);

        $save->handle($this->learner(), [
            'name' => $this->g_name, 'phone' => $this->g_phone, 'email' => $this->g_email, 'preferred_language' => $this->g_language,
            'relationship' => $this->g_relationship, 'is_primary_payer' => $this->g_payer, 'is_emergency_contact' => $this->g_emergency,
        ], $link);

        $this->showGuardianForm = false;
        $this->editingLinkId = null;
        $this->dispatch('guardians-changed');
    }

    public function cancelGuardian(): void
    {
        $this->showGuardianForm = false;
        $this->editingLinkId = null;
        $this->resetErrorBag();
    }

    public function removeGuardian(string $linkId, UnlinkGuardian $unlink): void
    {
        $this->ensure(P::GUARDIANS_MANAGE);
        $unlink->handle(LearnerGuardian::query()->where('learner_id', $this->learnerId)->with('guardian')->findOrFail($linkId));
        $this->dispatch('guardians-changed');
    }

    public function uploadDocument(UploadLearnerDocument $store): void
    {
        $this->ensure(P::LEARNERS_MANAGE);
        $this->validate(['upload' => ['required']]);
        if ($this->upload === null) {
            return;
        }

        $store->handle($this->learner(), $this->upload, $this->docType);
        $this->reset('upload');
    }

    public function deleteDocument(string $documentId, DeleteLearnerDocument $delete): void
    {
        $this->ensure(P::LEARNERS_MANAGE);
        $delete->handle(LearnerDocument::query()->where('learner_id', $this->learnerId)->findOrFail($documentId));
    }

    public function revealMedical(ViewMedicalNote $view): void
    {
        $this->medicalDraft = (string) $view->handle($this->learner());
        $this->medicalRevealed = true;
    }

    public function saveMedical(SaveMedicalNote $save): void
    {
        abort_unless($this->medicalRevealed, 403);
        $save->handle($this->learner(), $this->medicalDraft);
    }

    public function hideMedical(): void
    {
        $this->medicalRevealed = false;
        $this->medicalDraft = '';
    }

    public function render(LearnerResults $results): View
    {
        $learner = $this->learner()->load(['guardianLinks.guardian', 'documents']);

        return view('livewire.tenant.learners.show', [
            'learner' => $learner,
            'canManage' => Gate::allows(P::LEARNERS_MANAGE),
            'canGuardians' => Gate::allows(P::GUARDIANS_MANAGE),
            'canMedical' => Gate::allows(P::LEARNERS_MEDICAL),
            'relationships' => (array) config('kenya.relationships'),
            'languages' => (array) config('protrixx.locales'),
            'documentTypes' => UploadLearnerDocument::TYPES,
            'archive' => Gate::any([P::ASSESSMENTS_ENTER, P::ASSESSMENTS_MANAGE]) ? $results->archived($learner->id) : [],
        ])->title($learner->fullName());
    }

    private function learner(): Learner
    {
        return app(VisibleLearners::class)->query()->findOrFail($this->learnerId);
    }

    private function ensure(string $ability): void
    {
        abort_unless(Gate::allows($ability), 403);
    }
}
