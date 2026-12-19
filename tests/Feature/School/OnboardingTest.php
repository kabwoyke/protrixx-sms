<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Actions\SaveRole;
use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Actions\CompleteOnboarding;
use App\Domain\School\Actions\SaveAcademicYear;
use App\Domain\School\Actions\SaveBranding;
use App\Domain\School\Actions\SaveSchoolProfile;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use App\Livewire\Tenant\Onboarding\Wizard;
use App\Models\User;
use App\Support\Color\Contrast;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

const VALID_PROFILE = [
    'name' => 'Mwangaza Demo Academy',
    'ownership' => 'private',
    'residence' => 'mixed',
    'levels' => ['junior', 'upper_primary'],
    'county' => 'Nakuru',
    'sub_county' => 'Naivasha',
    'uic' => 'UIC-0001',
    'knec_code' => '',
    'nemis_code' => null,
    'motto' => 'Light and learning',
    'postal_address' => 'P.O. Box 12, Naivasha',
    'contact_phone' => '0700000011',
    'contact_email' => 'office@example.test',
];

function validTerms(int $year = 2031): array
{
    return [
        1 => ['starts_on' => "{$year}-01-06", 'ends_on' => "{$year}-04-04"],
        2 => ['starts_on' => "{$year}-04-28", 'ends_on' => "{$year}-08-01"],
        3 => ['starts_on' => "{$year}-08-25", 'ends_on' => "{$year}-10-31"],
    ];
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->a = Tenant::factory()->create(['slug' => 'onb-a']);
    $this->b = Tenant::factory()->create(['slug' => 'onb-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    $this->head = User::factory()->create();
    $this->teacher = User::factory()->create();
    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'onb-a']);
    SchoolMembership::factory()->create(['user_id' => $this->head->id]);
    SchoolMembership::factory()->create(['user_id' => $this->teacher->id]);
    $this->head->assignRole('Principal');
    $this->teacher->assignRole('Class Teacher');
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

describe('school profile', function (): void {
    it('saves, normalises optional fields and the phone, and audits before and after', function (): void {
        $this->actingAs($this->head);

        $school = app(SaveSchoolProfile::class)->handle(VALID_PROFILE);

        expect($school->fresh())
            ->name->toBe('Mwangaza Demo Academy')
            ->ownership->value->toBe('private')
            ->levels->toBe(['upper_primary', 'junior'])
            ->knec_code->toBeNull()
            ->nemis_code->toBeNull()
            ->contact_phone->toBe('+254700000011')
            ->onboarding_step->toBe(2);
        $row = AuditLog::query()->where('action', 'school.profile_updated')->sole();
        expect($row->after['county'])->toBe('Nakuru')->and($row->entity_id)->toBe($this->a->id);
    });

    it('rejects bad input', function (array $change, string $field): void {
        expect(fn () => app(SaveSchoolProfile::class)->handle($change + VALID_PROFILE))->toThrow(ValidationException::class);
        expect(Tenant::current()->county)->toBeNull();
    })->with([
        'unknown county' => [['county' => 'Atlantis'], 'county'],
        'no levels' => [['levels' => []], 'levels'],
        'invented level' => [['levels' => ['college']], 'levels'],
        'repeated level' => [['levels' => ['junior', 'junior']], 'levels'],
        'bad ownership' => [['ownership' => 'state'], 'ownership'],
        'short name' => [['name' => 'ab'], 'name'],
        'markup in identifier' => [['uic' => '<script>'], 'uic'],
        'bad email' => [['contact_email' => 'nope'], 'contact_email'],
        'bad phone' => [['contact_phone' => '12345'], 'contact_phone'],
    ]);

    it('never changes another school', function (): void {
        app(SaveSchoolProfile::class)->handle(VALID_PROFILE);

        expect(Tenant::query()->findOrFail($this->b->id)->county)->toBeNull();
    });
});

describe('branding', function (): void {
    it('darkens an accent colour that fails contrast and keeps one that passes', function (): void {
        $school = app(SaveBranding::class)->handle('#149EE2', null);
        expect($school->accent_color)->not->toBe('#149ee2')->and(Contrast::ratio($school->accent_color, '#ffffff'))->toBeGreaterThanOrEqual(4.5);

        expect(app(SaveBranding::class)->handle('#0D6996', null)->accent_color)->toBe('#0d6996');
    });

    it('can clear the accent', function (): void {
        app(SaveBranding::class)->handle('#0D6996', null);

        expect(app(SaveBranding::class)->handle('', null)->accent_color)->toBeNull();
    });

    it('rejects anything that is not a hex colour', function (string $value): void {
        expect(fn () => app(SaveBranding::class)->handle($value, null))->toThrow(ValidationException::class);
    })->with(['red', '#fff', 'javascript:alert(1)', '#12345g', 'url(x)']);

    it('stores the logo under the school\'s own folder, replaces and removes it', function (): void {
        $first = app(SaveBranding::class)->handle(null, UploadedFile::fake()->image('logo.png', 300, 300))->logo_path;
        expect($first)->toStartWith("tenants/{$this->a->id}/branding/logo-");
        Storage::disk('local')->assertExists($first);

        $second = app(SaveBranding::class)->handle(null, UploadedFile::fake()->image('new.jpg', 300, 300))->logo_path;
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);

        expect(app(SaveBranding::class)->handle(null, null, removeLogo: true)->logo_path)->toBeNull();
        Storage::disk('local')->assertMissing($second);
    });

    it('keeps the current logo when nothing is uploaded', function (): void {
        $path = app(SaveBranding::class)->handle(null, UploadedFile::fake()->image('logo.png', 100, 100))->logo_path;

        expect(app(SaveBranding::class)->handle('#0D6996', null)->logo_path)->toBe($path);
    });

    it('refuses SVG, scripts disguised as images, big files and huge dimensions', function (UploadedFile $file): void {
        expect(fn () => app(SaveBranding::class)->handle(null, $file))->toThrow(ValidationException::class);
        expect(Tenant::current()->logo_path)->toBeNull();
    })->with([
        'svg' => fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        'php as png' => fn () => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;'),
        'too heavy' => fn () => UploadedFile::fake()->image('big.png', 100, 100)->size(2048),
        'too wide' => fn () => UploadedFile::fake()->image('wide.png', 2500, 100),
    ]);

    it('serves the logo only to members of the school that owns it', function (): void {
        app(SaveBranding::class)->handle(null, UploadedFile::fake()->image('logo.png', 100, 100));

        $this->get('http://onb-a.localhost/school/logo')->assertRedirect('http://onb-a.localhost/login');
        $this->actingAs($this->teacher)->get('http://onb-a.localhost/school/logo')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get('http://onb-a.localhost/school/logo')->assertForbidden();
        $this->actingAs($this->head)->get('http://onb-b.localhost/school/logo')->assertForbidden();
    });

    it('answers 404 when there is no logo', function (): void {
        $this->actingAs($this->head)->get('http://onb-a.localhost/school/logo')->assertNotFound();
    });
});

describe('academic year', function (): void {
    it('saves a year with three terms, audited', function (): void {
        $year = app(SaveAcademicYear::class)->handle(2031, '2031-01-06', '2031-11-28', validTerms());

        expect($year->terms)->toHaveCount(3)->and(Term::query()->count())->toBe(3)->and(Tenant::current()->onboarding_step)->toBe(4);
        expect(AuditLog::query()->where('action', 'academic_year.saved')->sole()->after['year'])->toBe(2031);
    });

    it('replaces the terms when the same year is saved again', function (): void {
        app(SaveAcademicYear::class)->handle(2031, '2031-01-06', '2031-11-28', validTerms());
        $terms = validTerms();
        $terms[3]['ends_on'] = '2031-11-14';
        app(SaveAcademicYear::class)->handle(2031, '2031-01-06', '2031-11-28', $terms);

        expect(AcademicYear::query()->count())->toBe(1)->and(Term::query()->count())->toBe(3)
            ->and(Term::query()->where('number', 3)->sole()->ends_on->toDateString())->toBe('2031-11-14');
        expect(AuditLog::query()->where('action', 'academic_year.saved')->latest('id')->first()->before['year'])->toBe(2031);
    });

    it('rejects calendars that make no sense', function (callable $mutate): void {
        $terms = validTerms();
        $year = ['starts_on' => '2031-01-06', 'ends_on' => '2031-11-28'];
        $mutate($terms, $year);

        expect(fn () => app(SaveAcademicYear::class)->handle(2031, $year['starts_on'], $year['ends_on'], $terms))->toThrow(ValidationException::class);
        expect(AcademicYear::query()->count())->toBe(0);
    })->with([
        'term ends before it starts' => [function (array &$t): void {
            $t[1]['ends_on'] = '2031-01-01';
        }],
        'terms overlap' => [function (array &$t): void {
            $t[2]['starts_on'] = '2031-04-01';
        }],
        'terms out of order' => [function (array &$t): void {
            [$t[1], $t[2]] = [$t[2], $t[1]];
        }],
        'term outside the year' => [function (array &$t): void {
            $t[3]['ends_on'] = '2031-12-20';
        }],
        'missing term' => [function (array &$t): void {
            unset($t[3]);
        }],
        'not a date' => [function (array &$t): void {
            $t[1]['starts_on'] = 'soon';
        }],
        'year ends before it starts' => [function (array &$t, array &$y): void {
            $y['ends_on'] = '2030-12-01';
        }],
    ]);

    it('lets two schools have the same year independently', function (): void {
        app(SaveAcademicYear::class)->handle(2031, '2031-01-06', '2031-11-28', validTerms());
        Tenancy::run($this->b->id, fn () => app(SaveAcademicYear::class)->handle(2031, '2031-01-05', '2031-12-01', validTerms()));

        expect(AcademicYear::query()->count())->toBe(1)->and(Tenancy::run($this->b->id, fn () => AcademicYear::query()->count()))->toBe(1);
    });

    it('cannot attach a term to another school\'s year (composite foreign key)', function (): void {
        $foreign = Tenancy::run($this->b->id, fn () => AcademicYear::factory()->create());

        expect(fn () => Term::query()->create(['academic_year_id' => $foreign->id, 'number' => 1, 'starts_on' => '2031-01-06', 'ends_on' => '2031-04-04']))->toThrow(QueryException::class);
    });
});

describe('finishing', function (): void {
    it('needs a profile and a year first', function (): void {
        expect(fn () => app(CompleteOnboarding::class)->handle())->toThrow(ValidationException::class);

        app(SaveSchoolProfile::class)->handle(VALID_PROFILE);
        expect(fn () => app(CompleteOnboarding::class)->handle())->toThrow(ValidationException::class);

        app(SaveAcademicYear::class)->handle(2031, '2031-01-06', '2031-11-28', validTerms());
        expect(app(CompleteOnboarding::class)->handle()->isOnboarded())->toBeTrue();
    });

    it('is recorded once, however many times it is called', function (): void {
        app(SaveSchoolProfile::class)->handle(VALID_PROFILE);
        app(SaveAcademicYear::class)->handle(2031, '2031-01-06', '2031-11-28', validTerms());
        app(CompleteOnboarding::class)->handle();
        app(CompleteOnboarding::class)->handle();

        expect(AuditLog::query()->where('action', 'school.onboarding_completed')->count())->toBe(1);
    });
});

describe('the wizard', function (): void {
    it('is closed to people without the ability', function (): void {
        $this->actingAs($this->teacher);

        $this->get('http://onb-a.localhost/onboarding')->assertForbidden();
        Livewire::test(Wizard::class)->assertForbidden();
    });

    it('walks through all four steps and finishes', function (): void {
        $this->actingAs($this->head);
        $wizard = Livewire::test(Wizard::class)->assertSet('step', 1)->assertSet('name', $this->a->name);

        $wizard->set('ownership', 'public')->set('residence', 'day')->set('levels', ['lower_primary'])->set('county', 'Kisumu')
            ->call('saveProfile')->assertHasNoErrors()->assertSet('step', 2);

        $wizard->set('accent_color', '#149EE2')->call('saveBranding')->assertHasNoErrors()->assertSet('step', 3)->assertSet('accentNote', __('ui.onboarding.branding.darkened', ['color' => Tenant::current()->accent_color]));

        $wizard->set('year', 2031)->set('starts_on', '2031-01-06')->set('ends_on', '2031-11-28')->set('terms', validTerms())
            ->call('saveCalendar')->assertHasNoErrors()->assertSet('step', 4);

        $wizard->call('finish')->assertRedirect(route('tenant.home'));
        expect(Tenant::current()->isOnboarded())->toBeTrue();
    });

    it('resumes where the school stopped', function (): void {
        $this->actingAs($this->head);
        app(SaveSchoolProfile::class)->handle(VALID_PROFILE);

        Livewire::test(Wizard::class)->assertSet('step', 2)->assertSet('county', 'Nakuru')->assertSet('levels', ['upper_primary', 'junior']);
    });

    it('shows field errors and stays on the step', function (): void {
        $this->actingAs($this->head);

        Livewire::test(Wizard::class)->call('saveProfile')->assertHasErrors(['ownership', 'residence', 'levels', 'county'])->assertSet('step', 1);
        Livewire::test(Wizard::class)->set('accent_color', 'blue')->call('saveBranding')->assertHasErrors('accent_color')->assertSet('step', 1);
    });

    it('shows calendar errors against the right term', function (): void {
        $this->actingAs($this->head);
        $terms = validTerms();
        $terms[2]['starts_on'] = '2031-03-01';

        Livewire::test(Wizard::class)->set('year', 2031)->set('starts_on', '2031-01-06')->set('ends_on', '2031-11-28')->set('terms', $terms)
            ->call('saveCalendar')->assertHasErrors('terms.2.starts_on');
    });

    it('will not jump ahead of the steps reached, and the step cannot be set from the browser', function (): void {
        $this->actingAs($this->head);

        Livewire::test(Wizard::class)->call('go', 4)->assertSet('step', 1)->call('go', 0)->assertSet('step', 1);
        expect(fn () => Livewire::test(Wizard::class)->set('step', 4))->toThrow(Exception::class, 'Cannot update locked property');
    });

    it('loads an existing year when the year is chosen', function (): void {
        $this->actingAs($this->head);
        app(SaveAcademicYear::class)->handle(2031, '2031-01-06', '2031-11-28', validTerms());

        Livewire::test(Wizard::class)->set('year', 2031)->assertSet('starts_on', '2031-01-06')->assertSet('terms.2.starts_on', '2031-04-28')
            ->set('year', 2040)->assertSet('starts_on', '')->assertSet('terms.1.starts_on', '');
    });

    it('needs the academic-year ability to save the calendar', function (): void {
        $registrar = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $registrar->id]);
        $registrar->assignRole(app(SaveRole::class)->handle(null, 'School editor', [PermissionCatalogue::SCHOOL_MANAGE]));
        $this->actingAs($registrar);

        Livewire::test(Wizard::class)->set('year', 2031)->set('starts_on', '2031-01-06')->set('ends_on', '2031-11-28')->set('terms', validTerms())->call('saveCalendar')->assertForbidden();
        expect(AcademicYear::query()->count())->toBe(0);
    });

    it('takes a logo upload', function (): void {
        $this->actingAs($this->head);

        Livewire::test(Wizard::class)->set('logo', UploadedFile::fake()->image('logo.png', 100, 100))->call('saveBranding')->assertHasNoErrors();

        expect(Tenant::current()->logo_path)->not->toBeNull();
    });
});
