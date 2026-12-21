<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Actions\SaveLearnerRatings;
use App\Domain\Assessment\Models\CommentBankEntry;
use App\Domain\Assessment\Models\LearnerComment;
use App\Domain\Assessment\Models\LearnerRating;
use App\Domain\Assessment\RatingAccess;
use App\Domain\Assessment\RatingFramework;
use App\Domain\Assessment\Roster;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\School\Models\Term;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** A class teacher rates one learner at a time, which keeps it usable on a phone. */
#[Layout('layouts.app')]
class Ratings extends Component
{
    #[Url]
    public string $class = '';

    #[Url]
    public string $term = '';

    #[Url]
    public string $learner = '';

    /** @var array<string, string> item code => rating */
    public array $ratings = [];

    public string $comment = '';

    public bool $saved = false;

    public function mount(): void
    {
        $this->ensureAllowed();
        $this->choose();
    }

    public function updatedClass(): void
    {
        $this->reset('term', 'learner');
        $this->choose();
    }

    public function updatedTerm(): void
    {
        $this->choose();
    }

    public function updatedLearner(): void
    {
        $this->choose();
    }

    public function updated(string $property): void
    {
        if ($property === 'comment' || str_starts_with($property, 'ratings.')) {
            $this->saved = false;
        }
    }

    /** Add a sentence from the bank to the end of the comment. */
    public function insert(string $pick): void
    {
        $this->ensureAllowed();
        [$id, $language] = array_pad(explode(':', $pick), 2, '');
        $entry = CommentBankEntry::query()->find($id);
        $text = $language === 'sw' ? $entry?->text_sw : $entry?->text_en;
        if ($text !== null) {
            $this->comment = trim($this->comment.' '.$text);
            $this->saved = false;
        }
    }

    public function save(SaveLearnerRatings $save): void
    {
        $this->ensureAllowed();
        $this->resetErrorBag();
        [$class, $term] = $this->current();
        abort_if($class === null || $term === null, 404);

        $save->handle($class, $term, $this->learner, $this->ratings, $this->comment);
        $this->saved = true;
    }

    public function render(RatingAccess $access, Roster $roster, RatingFramework $framework): View
    {
        $this->ensureAllowed();
        [$class, $term] = $this->current();

        return view('livewire.tenant.assessment.ratings', [
            'classes' => $this->classes($access),
            'terms' => $class === null ? collect() : Term::query()->where('academic_year_id', $class->academic_year_id)->orderBy('number')->get(),
            'learners' => $class === null || $term === null ? [] : $roster->inClass($class, $term),
            'areas' => $framework->areas(),
            'scale' => $framework->scale(),
            'isStub' => $framework->isStub(),
            'bank' => CommentBankEntry::query()->orderBy('created_at')->orderBy('id')->get(),
            'canManage' => Gate::allows(P::ASSESSMENTS_MANAGE),
        ])->title(__('ui.ratings.title'));
    }

    /** Make the chosen class, term and learner valid, then load what is already recorded. */
    private function choose(): void
    {
        $this->resetErrorBag();
        $this->saved = false;
        $classes = $this->classes(app(RatingAccess::class));
        if (! $classes->contains('id', $this->class)) {
            $this->class = (string) $classes->first()?->id;
        }

        $class = $classes->firstWhere('id', $this->class);
        $terms = $class === null ? collect() : Term::query()->where('academic_year_id', $class->academic_year_id)->orderBy('number')->get();
        if (! $terms->contains('id', $this->term)) {
            $this->term = (string) ($terms->first(fn (Term $t): bool => $t->ends_on->endOfDay()->isFuture())->id ?? $terms->last()?->id);
        }

        $term = $terms->firstWhere('id', $this->term);
        $ids = $class === null || $term === null ? [] : array_column(app(Roster::class)->inClass($class, $term), 'id');
        if (! in_array($this->learner, $ids, true)) {
            $this->learner = $ids[0] ?? '';
        }

        $stored = LearnerRating::query()->where('learner_id', $this->learner)->where('term_id', $this->term)->pluck('rating', 'item_code');
        $this->ratings = array_map(fn (string $area): string => '', app(RatingFramework::class)->codes());
        foreach ($this->ratings as $code => $blank) {
            $this->ratings[$code] = (string) $stored->get($code, $blank);
        }
        $this->comment = (string) LearnerComment::query()->where('learner_id', $this->learner)->where('term_id', $this->term)->value('body');
    }

    /** @return Collection<int, ClassGroup> */
    private function classes(RatingAccess $access): Collection
    {
        return $access->classes()->with(['level', 'stream', 'academicYear'])->get()
            ->sortBy(fn (ClassGroup $c): string => (9999 - $c->academicYear->year).sprintf('%03d', $c->level->position).$c->displayName())->values();
    }

    /** @return array{ClassGroup|null, Term|null} */
    private function current(): array
    {
        $class = app(RatingAccess::class)->classes()->whereKey($this->class)->first();

        return [$class, $class === null ? null : Term::query()->where('academic_year_id', $class->academic_year_id)->whereKey($this->term)->first()];
    }

    private function ensureAllowed(): void
    {
        abort_unless(Gate::any([P::ASSESSMENTS_ENTER, P::ASSESSMENTS_MANAGE]), 403);
    }
}
