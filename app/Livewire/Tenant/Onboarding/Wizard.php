<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Onboarding;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Actions\CompleteOnboarding;
use App\Domain\School\Actions\SaveAcademicYear;
use App\Domain\School\Actions\SaveBranding;
use App\Domain\School\Actions\SaveSchoolProfile;
use App\Domain\School\Enums\Ownership;
use App\Domain\School\Enums\Residence;
use App\Domain\School\Enums\SchoolLevel;
use App\Domain\School\Models\AcademicYear;
use App\Support\Color\AccentColor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Four resumable steps: profile, branding, calendar, review. Each step saves on its own, so a
 * half-finished set-up is picked up where it stopped, by anyone allowed to manage the school.
 */
#[Layout('layouts.app')]
class Wizard extends Component
{
    use WithFileUploads;

    public const STEPS = 4;

    #[Locked]
    public int $step = 1;

    public string $name = '';

    public string $ownership = '';

    public string $residence = '';

    /** @var list<string> */
    public array $levels = [];

    public string $county = '';

    public string $sub_county = '';

    public string $uic = '';

    public string $knec_code = '';

    public string $nemis_code = '';

    public string $motto = '';

    public string $postal_address = '';

    public string $contact_phone = '';

    public string $contact_email = '';

    public string $accent_color = '';

    public bool $remove_logo = false;

    public ?TemporaryUploadedFile $logo = null;

    public ?string $accentNote = null;

    public int $year = 0;

    public string $starts_on = '';

    public string $ends_on = '';

    /** @var array<int, array{starts_on: string, ends_on: string}> */
    public array $terms = [];

    public function mount(): void
    {
        $this->authorizeManage();

        $school = Tenant::current();
        $this->name = $school->name;
        $this->ownership = $school->ownership->value ?? '';
        $this->residence = $school->residence->value ?? '';
        $this->levels = $school->levels ?? [];
        $this->county = (string) $school->county;
        $this->sub_county = (string) $school->sub_county;
        $this->uic = (string) $school->uic;
        $this->knec_code = (string) $school->knec_code;
        $this->nemis_code = (string) $school->nemis_code;
        $this->motto = (string) $school->motto;
        $this->postal_address = (string) $school->postal_address;
        $this->contact_phone = (string) $school->contact_phone;
        $this->contact_email = (string) $school->contact_email;
        $this->accent_color = (string) $school->accent_color;

        $this->year = (int) now()->year;
        foreach (range(1, SaveAcademicYear::TERMS) as $n) {
            $this->terms[$n] = ['starts_on' => '', 'ends_on' => ''];
        }
        $this->loadYear();

        $this->step = $school->isOnboarded() ? 1 : min(max($school->onboarding_step, 1), self::STEPS);
    }

    public function go(int $step): void
    {
        $this->authorizeManage();
        $reached = Tenant::current()->onboarding_step;

        if ($step >= 1 && $step <= min(self::STEPS, max($reached, 1))) {
            $this->step = $step;
        }
    }

    public function updatedYear(): void
    {
        $this->loadYear();
    }

    public function saveProfile(SaveSchoolProfile $save): void
    {
        $this->authorizeManage();

        $save->handle($this->only(['name', 'ownership', 'residence', 'levels', 'county', 'sub_county', 'uic', 'knec_code', 'nemis_code', 'motto', 'postal_address', 'contact_phone', 'contact_email']));
        $this->step = 2;
    }

    public function saveBranding(SaveBranding $save): void
    {
        $this->authorizeManage();

        $school = $save->handle($this->accent_color, $this->logo, $this->remove_logo);

        $this->accentNote = null;
        if ($this->accent_color !== '' && $school->accent_color !== strtolower($this->accent_color)) {
            $this->accentNote = trans('ui.onboarding.branding.darkened', ['color' => (string) $school->accent_color]);
        }
        $this->accent_color = (string) $school->accent_color;
        $this->logo = null;
        $this->remove_logo = false;
        $this->step = 3;
    }

    public function saveCalendar(SaveAcademicYear $save): void
    {
        $this->authorizeManage();
        abort_unless(Gate::allows(PermissionCatalogue::ACADEMIC_YEAR_MANAGE), 403);

        $save->handle($this->year, $this->starts_on, $this->ends_on, $this->terms);
        $this->step = 4;
    }

    public function finish(CompleteOnboarding $complete): mixed
    {
        $this->authorizeManage();
        $complete->handle();

        return $this->redirectRoute('tenant.home', navigate: true);
    }

    public function render(): View
    {
        $school = Tenant::current();

        return view('livewire.tenant.onboarding.wizard', [
            'counties' => (array) config('kenya.counties'),
            'ownerships' => Ownership::cases(),
            'residences' => Residence::cases(),
            'allLevels' => SchoolLevel::cases(),
            'defaultAccent' => (string) config('protrixx.default_accent'),
            'hasLogo' => $school->logo_path !== null,
            'previewAccent' => $this->previewAccent(),
            'yearsSaved' => AcademicYear::query()->orderByDesc('year')->pluck('year')->all(),
            'reached' => $school->onboarding_step,
        ])->title(__('ui.onboarding.title'));
    }

    private function previewAccent(): ?string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $this->accent_color) === 1 ? AccentColor::accessible($this->accent_color) : null;
    }

    private function loadYear(): void
    {
        $existing = AcademicYear::query()->with('terms')->where('year', $this->year)->first();

        $this->starts_on = $existing?->starts_on->toDateString() ?? '';
        $this->ends_on = $existing?->ends_on->toDateString() ?? '';
        foreach (range(1, SaveAcademicYear::TERMS) as $n) {
            $term = $existing?->terms->firstWhere('number', $n);
            $this->terms[$n] = ['starts_on' => $term?->starts_on->toDateString() ?? '', 'ends_on' => $term?->ends_on->toDateString() ?? ''];
        }
    }

    private function authorizeManage(): void
    {
        abort_unless(Gate::allows(PermissionCatalogue::SCHOOL_MANAGE), 403);
    }
}
