<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Learners;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Consent\Actions\GiveConsent;
use App\Domain\Consent\Actions\WithdrawConsent;
use App\Domain\Consent\ConsentPurpose;
use App\Domain\Consent\Models\Consent;
use App\Domain\Learners\Actions\DeleteLearnerPhoto;
use App\Domain\Learners\Actions\SaveLearnerPhoto;
use App\Domain\Learners\LearnerPhoto;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use App\Support\Time\Clock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** The photo and consent register on a learner's page. */
class PhotoConsent extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $learnerId = '';

    /** Guardian id, or "self" for an adult learner. */
    public string $givenBy = '';

    public string $givenOn = '';

    public ?TemporaryUploadedFile $photo = null;

    public function mount(string $learnerId): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
        $this->learnerId = app(VisibleLearners::class)->query()->findOrFail($learnerId)->id;
        $this->givenOn = Clock::display(now())->toDateString();
    }

    public function give(string $purpose, GiveConsent $give): void
    {
        $case = ConsentPurpose::tryFrom($purpose);
        abort_if($case === null, 404);

        if ($this->givenBy === '') {
            $this->addError('guardian_id', __('ui.consent.choose_who'));

            return;
        }

        $give->handle($this->learner(), $case, $this->givenBy === 'self' ? null : $this->givenBy, $this->givenOn);
        $this->resetErrorBag();
    }

    public function withdraw(string $consentId, WithdrawConsent $withdraw): void
    {
        $withdraw->handle(Consent::query()->where('learner_id', $this->learnerId)->findOrFail($consentId));
    }

    public function uploadPhoto(SaveLearnerPhoto $save): void
    {
        abort_unless(Gate::allows(P::LEARNERS_MANAGE), 403);
        $this->validate(['photo' => ['required']]);
        if ($this->photo === null) {
            return;
        }

        $save->handle($this->learner(), $this->photo);
        $this->reset('photo');
    }

    public function deletePhoto(DeleteLearnerPhoto $delete): void
    {
        abort_unless(Gate::allows(P::LEARNERS_MANAGE), 403);
        $delete->handle($this->learner());
    }

    /** A guardian added or removed above changes who can be picked. */
    #[On('guardians-changed')]
    public function refreshGuardians(): void {}

    public function render(LearnerPhoto $photos): View
    {
        $learner = $this->learner()->load('guardianLinks.guardian');
        $consents = Consent::query()->where('learner_id', $learner->id)->with('guardian')->latest()->orderByDesc('id')->get();

        return view('livewire.tenant.learners.photo-consent', [
            'learner' => $learner,
            'photoUrl' => $photos->url($learner),
            'consents' => $consents,
            'active' => $consents->whereNull('withdrawn_at')->keyBy(fn (Consent $c): string => $c->purpose->value),
            'purposes' => ConsentPurpose::cases(),
            'isAdult' => $learner->date_of_birth->age >= GiveConsent::ADULT_AGE,
            'canConsent' => Gate::allows(P::CONSENT_MANAGE),
            'canManage' => Gate::allows(P::LEARNERS_MANAGE),
        ]);
    }

    private function learner(): Learner
    {
        return app(VisibleLearners::class)->query()->findOrFail($this->learnerId);
    }
}
