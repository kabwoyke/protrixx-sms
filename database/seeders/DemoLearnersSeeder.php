<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Classes\Actions\SyncLevels;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\Level;
use App\Domain\Classes\Models\Stream;
use App\Domain\Imports\BulkInsert;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fills demo-secondary with a full school of invented learners, for trying search, ID cards and
 * the end-of-year rollover. Not part of db:seed, which leaves that school waiting for set-up; run
 * it with `php artisan db:seed --class=DemoLearnersSeeder` after the demo schools exist. Running
 * it again adds nothing.
 */
class DemoLearnersSeeder extends Seeder
{
    public const COUNT = 2000;

    private const SCHOOL = 'demo-secondary';

    private const STREAMS = ['East', 'West', 'North', 'South'];

    private const GIRLS = ['Wanjiku', 'Achieng', 'Mwende', 'Atieno', 'Njeri', 'Chebet', 'Wairimu', 'Naliaka', 'Akinyi', 'Nyambura', 'Muthoni', 'Adhiambo', 'Nekesa', 'Gathoni', 'Kerubo', 'Zawadi'];

    private const BOYS = ['Otieno', 'Kamau', 'Kiprop', 'Barasa', 'Mutiso', 'Odhiambo', 'Karanja', 'Maina', 'Kimani', 'Omondi', 'Wafula', 'Cheruiyot', 'Mutua', 'Ouma', 'Kipchumba', 'Juma'];

    private const LAST_NAMES = ['Mwangi', 'Ochieng', 'Kiptoo', 'Njoroge', 'Wekesa', 'Mutai', 'Kariuki', 'Nyongesa', 'Rotich', 'Onyango', 'Githinji', 'Simiyu', 'Koech'];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The demo learners are for local development and tests only; refusing to run in '.app()->environment().'.');
        }

        $school = Tenant::query()->findOrFail(DemoSchoolsSeeder::tenantId(self::SCHOOL));

        Tenancy::run($school->id, function () use ($school): void {
            if (Learner::query()->where('admission_no', 'like', 'DEMO-%')->exists()) {
                return;
            }

            DB::transaction(function () use ($school): void {
                $school->forceFill(['onboarding_step' => 4, 'onboarding_completed_at' => $school->onboarding_completed_at ?? now()])->save();
                $this->learners($this->classes((array) $school->levels));
            });
        });
    }

    /**
     * This year's and next year's calendars, and this year's classes.
     *
     * @param  list<string>  $bands
     * @return list<ClassGroup>
     */
    private function classes(array $bands): array
    {
        app(SyncLevels::class)->handle($bands);

        $year = (int) now()->year;
        foreach ([$year, $year + 1] as $each) {
            AcademicYear::query()->firstOrCreate(['year' => $each], ['starts_on' => "{$each}-01-05", 'ends_on' => "{$each}-11-27"]);
        }
        $current = AcademicYear::query()->where('year', $year)->sole();

        $streams = array_map(fn (string $name): Stream => Stream::query()->firstOrCreate(['name' => $name]), self::STREAMS);
        $classes = [];
        foreach (Level::query()->orderBy('position')->get() as $level) {
            foreach ($streams as $stream) {
                $classes[] = ClassGroup::query()->firstOrCreate(['academic_year_id' => $current->id, 'level_id' => $level->id, 'stream_id' => $stream->id]);
            }
        }

        return $classes;
    }

    /** @param list<ClassGroup> $classes */
    private function learners(array $classes): void
    {
        $positions = Level::query()->pluck('position', 'id');
        $lowest = (int) $positions->min();
        $started = now()->year.'-01-05';
        $learners = $guardians = $links = $enrolments = [];
        $learnerIds = new Learner;
        $guardianIds = new Guardian;

        for ($i = 1; $i <= self::COUNT; $i++) {
            $class = $classes[($i - 1) % count($classes)];
            $female = $i % 2 === 0;
            $first = $female ? self::GIRLS[$i % count(self::GIRLS)] : self::BOYS[$i % count(self::BOYS)];
            $last = self::LAST_NAMES[$i % count(self::LAST_NAMES)];
            // About 12 years old in the lowest class here, a year older for each level up.
            $age = 12 + ((int) $positions[$class->level_id] - $lowest);
            $id = $learnerIds->newUniqueId();
            $guardianId = $guardianIds->newUniqueId();

            $learners[] = [
                'id' => $id, 'admission_no' => sprintf('DEMO-%05d', $i), 'first_name' => $first, 'last_name' => $last,
                'gender' => $female ? 'female' : 'male',
                'date_of_birth' => sprintf('%d-%02d-%02d', now()->year - $age, $i % 12 + 1, $i % 28 + 1),
                'admitted_on' => $started, 'status' => 'active',
            ];
            $guardians[] = ['id' => $guardianId, 'name' => 'Parent '.$last, 'phone' => sprintf('+2547000000%02d', $i % 100), 'preferred_language' => $i % 3 === 0 ? 'sw' : 'en'];
            $links[] = ['learner_id' => $id, 'guardian_id' => $guardianId, 'relationship' => 'guardian', 'is_primary_payer' => true, 'is_emergency_contact' => true];
            $enrolments[] = ['learner_id' => $id, 'class_group_id' => $class->id, 'academic_year_id' => $class->academic_year_id, 'status' => 'active', 'started_on' => $started];
        }

        BulkInsert::into(Learner::class, $learners);
        BulkInsert::into(Guardian::class, $guardians);
        BulkInsert::into(LearnerGuardian::class, $links);
        BulkInsert::into(Enrolment::class, $enrolments);
    }
}
