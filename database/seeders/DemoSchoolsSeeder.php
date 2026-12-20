<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Models\Role;
use App\Domain\Access\RoleTemplates;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Two fake schools for development: demo-primary (finished set-up) and demo-secondary (set-up
 * still to do, so the nudge shows). Ids are fixed so bookmarks, tests and docs stay valid, and
 * running it again changes nothing. Everything is invented: Kenyan-style names and
 * +2547000000xx phone numbers. Never real learner or staff data. Sign-in emails are @gmail.com by
 * the owner's choice, to be easy to type; they may belong to real people, so local mail must stay
 * on the log driver.
 *
 * Every demo account uses the password below. That is acceptable only because this refuses to run
 * anywhere but a local or testing environment.
 */
class DemoSchoolsSeeder extends Seeder
{
    public const PASSWORD = '123456';

    public const PLATFORM_ADMIN_EMAIL = 'admin@gmail.com';

    private const FIRST_NAMES = ['Wanjiku', 'Otieno', 'Achieng', 'Kamau', 'Mwende', 'Kiprop', 'Atieno', 'Njeri', 'Barasa', 'Chebet', 'Mutiso', 'Wairimu', 'Odhiambo', 'Naliaka', 'Karanja', 'Akinyi', 'Maina', 'Jepkemoi', 'Kimani', 'Nyambura', 'Omondi', 'Wafula', 'Muthoni', 'Cheruiyot', 'Adhiambo', 'Mutua', 'Nekesa', 'Gathoni', 'Ouma', 'Kerubo', 'Mwangi', 'Anyango', 'Kipchumba', 'Wangari', 'Juma', 'Zawadi'];

    private const LAST_NAMES = ['Mwangi', 'Ochieng', 'Kiptoo', 'Njoroge', 'Wekesa', 'Mutai', 'Otieno', 'Kariuki', 'Nyongesa', 'Rotich'];

    /** @var array<string, array<string, mixed>> */
    private const SCHOOLS = [
        'demo-primary' => [
            'index' => 1,
            'name' => 'Mwangaza Demo Primary School',
            'ownership' => 'public',
            'residence' => 'day',
            'levels' => ['pre_primary', 'lower_primary', 'upper_primary'],
            'county' => 'Kiambu',
            'sub_county' => 'Thika Town',
            'onboarded' => true,
        ],
        'demo-secondary' => [
            'index' => 2,
            'name' => 'Tumaini Demo Secondary School',
            'ownership' => 'private',
            'residence' => 'boarding',
            'levels' => ['junior', 'senior'],
            'county' => 'Nakuru',
            'sub_county' => 'Naivasha',
            'onboarded' => false,
        ],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The demo schools are for local development and tests only; refusing to run in '.app()->environment().'.');
        }

        $this->platformAdmin();

        foreach (self::SCHOOLS as $slug => $profile) {
            $this->school($slug, $profile);
        }

        $this->command?->info('Demo schools ready. Every account uses password "'.self::PASSWORD.'".');
        $this->command?->table(['School', 'Role', 'Email', 'Phone'], $this->logins());
    }

    public static function tenantId(string $slug): string
    {
        return self::id('T', (int) self::SCHOOLS[$slug]['index']);
    }

    public static function userId(string $slug, int $position): string
    {
        return self::id('P', (int) self::SCHOOLS[$slug]['index'] * 100 + $position);
    }

    public static function email(string $slug, string $roleKey): string
    {
        // principal@gmail.com at the first school, principal2@gmail.com at the second.
        $index = (int) self::SCHOOLS[$slug]['index'];

        return str_replace('_', '-', $roleKey).($index === 1 ? '' : $index).'@gmail.com';
    }

    public static function phone(string $slug, int $position): string
    {
        return sprintf('+2547000000%02d', ((int) self::SCHOOLS[$slug]['index'] - 1) * 18 + $position);
    }

    /** A valid, fixed ULID: "01JDEM", a one-letter kind, then the number padded to 19 digits. */
    private static function id(string $kind, int $number): string
    {
        return '01JDEM'.$kind.str_pad((string) $number, 19, '0', STR_PAD_LEFT);
    }

    private function platformAdmin(): void
    {
        $admin = PlatformAdmin::query()->firstOrNew(['email' => self::PLATFORM_ADMIN_EMAIL], ['name' => 'Demo Console Admin']);

        if (! $admin->exists || ! Hash::check(self::PASSWORD, $admin->password)) {
            $admin->password = self::PASSWORD;
            $admin->save();
        }
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function school(string $slug, array $profile): void
    {
        $id = self::tenantId($slug);
        $school = Tenant::query()->find($id) ?? (new Tenant)->forceFill(['id' => $id, 'slug' => $slug]);
        $school->forceFill([
            'name' => $profile['name'],
            'ownership' => $profile['ownership'],
            'residence' => $profile['residence'],
            'levels' => $profile['levels'],
            'county' => $profile['county'],
            'sub_county' => $profile['sub_county'],
            'contact_email' => self::email($slug, 'office'),
            'contact_phone' => '+254700000000',
            'onboarding_step' => $profile['onboarded'] ? 4 : 1,
            'onboarding_completed_at' => $profile['onboarded'] ? ($school->onboarding_completed_at ?? now()) : null,
        ])->save();

        (new ProvisionSchoolRoles)->handle($school);

        Tenancy::run($school->id, function () use ($slug, $profile): void {
            $position = 0;
            foreach (RoleTemplates::all() as $key => $template) {
                $position++;
                $user = $this->person($slug, $key, $position, $template['name']);

                SchoolMembership::query()->firstOrCreate(['user_id' => $user->id], ['status' => 'active']);

                $role = Role::query()->where('template_key', $key)->first();
                if ($role !== null && ! $user->hasRole($role)) {
                    $user->assignRole($role);
                }
            }

            if ($profile['onboarded']) {
                $this->calendar();
            }
        });
    }

    private function person(string $slug, string $roleKey, int $position, string $roleName): User
    {
        $name = self::FIRST_NAMES[($position * 2 + (int) self::SCHOOLS[$slug]['index']) % count(self::FIRST_NAMES)].' '.self::LAST_NAMES[$position % count(self::LAST_NAMES)];

        $user = User::query()->find(self::userId($slug, $position)) ?? (new User)->forceFill(['id' => self::userId($slug, $position)]);
        $user->forceFill([
            'name' => $name.' ('.$roleName.')',
            'email' => self::email($slug, $roleKey),
            'phone' => self::phone($slug, $position),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        // Also on a re-run, so a database seeded with an older demo password picks up this one.
        if (! $user->exists || ! Hash::check(self::PASSWORD, $user->password)) {
            $user->forceFill(['password' => Hash::make(self::PASSWORD)]);
        }

        $user->save();

        return $user;
    }

    /** This year's calendar, entered as data like any school would (illustrative dates only). */
    private function calendar(): void
    {
        $year = (int) now()->year;
        $academicYear = AcademicYear::query()->updateOrCreate(['year' => $year], ['starts_on' => "{$year}-01-05", 'ends_on' => "{$year}-11-27"]);

        foreach ([1 => ['01-05', '04-03'], 2 => ['04-27', '07-31'], 3 => ['08-24', '10-30']] as $number => [$from, $to]) {
            $academicYear->terms()->updateOrCreate(['number' => $number], ['starts_on' => "{$year}-{$from}", 'ends_on' => "{$year}-{$to}"]);
        }
    }

    /**
     * @return list<array{string, string, string, string}>
     */
    private function logins(): array
    {
        $rows = [];
        foreach (array_keys(self::SCHOOLS) as $slug) {
            $position = 0;
            foreach (RoleTemplates::all() as $key => $template) {
                $position++;
                $rows[] = [$slug, $template['name'], self::email($slug, $key), self::phone($slug, $position)];
            }
        }

        return $rows;
    }
}
