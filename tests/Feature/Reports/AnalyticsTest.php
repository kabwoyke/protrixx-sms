<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\AssessmentType;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Reports\Actions\ExportAnalytics;
use App\Domain\Reports\Analytics;
use App\Domain\Reports\CbcTermResults;
use App\Domain\School\Models\Term;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Livewire\Tenant\Reports\Analytics as Screen;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function (): void {
    $school = Tenant::factory()->create(['slug' => 'figures-a']);
    (new ProvisionSchoolRoles)->handle($school);
    Tenancy::set($school->id);
    URL::defaults(['school' => $school->slug]);

    foreach (['Principal' => 'head', 'Subject Teacher' => 'teacher', 'Bursar' => 'bursar'] as $role => $key) {
        $user = User::factory()->create(['name' => 'Staff '.$key]);
        $membership = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->{$key} = $user;
        $this->{$key.'Membership'} = $membership;
    }

    $this->first = SubjectAllocation::factory()->create(['teacher_membership_id' => $this->teacherMembership->id]);
    $this->class = $this->first->classGroup;
    $this->second = SubjectAllocation::factory()->create(['class_group_id' => $this->class->id]);
    $this->term = Term::factory()->create(['academic_year_id' => $this->class->academic_year_id]);
    $scheme = GradingScheme::factory()->published()->create();
    $this->girl = Learner::factory()->create(['gender' => 'female']);
    $this->boy = Learner::factory()->create(['gender' => 'male']);

    foreach ([[$this->first, '80', '40'], [$this->second, '60', '20']] as [$allocation, $girlScore, $boyScore]) {
        $sheet = Assessment::factory()->create(['allocation_id' => $allocation->id, 'term_id' => $this->term->id, 'grading_scheme_id' => $scheme->id, 'type' => AssessmentType::EndTerm]);
        $sheet->forceFill(['status' => 'submitted'])->save();
        foreach ([[$this->girl, $girlScore], [$this->boy, $boyScore]] as [$learner, $score]) {
            AssessmentResult::factory()->create(['assessment_id' => $sheet->id, 'learner_id' => $learner->id, 'score' => $score, 'percent' => $score, 'level' => (int) $score >= 50 ? 'HIGH' : 'LOW']);
        }
    }

    $this->actingAs($this->head);
    app(SetTenantSetting::class)->handle(SettingCatalogue::REPORT_CBC_WEIGHTS, 'end_term:100');
    app(SetTenantSetting::class)->handle(SettingCatalogue::AT_RISK_PERCENT, 40);
});

function figures(): array
{
    return app(Analytics::class)->for(test()->class->level, test()->term);
}

it('agrees with the term results the report cards print', function (): void {
    $printed = app(CbcTermResults::class)->for($this->class, $this->term, ['end_term' => 100]);
    $first = fn (string $id): int => (int) collect($printed[$id])->firstWhere('subject_id', $this->first->subject_id)['percent'];

    $view = figures();

    expect(collect($view['subjects'])->firstWhere('key', $this->first->subject_id))->toMatchArray(['mean' => number_format(($first($this->girl->id) + $first($this->boy->id)) / 2, 2), 'count' => 2])
        ->and(collect($view['genders'])->pluck('mean', 'key')->all())->toBe(['female' => '70.00', 'male' => '30.00'])
        ->and($view['classes'][0]['mean'])->toBe('50.00')
        ->and($view['trend'])->toHaveCount(1)
        ->and($view['levels'][$this->first->subject->name])->toBe(['HIGH' => 1, 'LOW' => 1])
        ->and(array_column($view['at_risk'], 'admission_no'))->toBe([$this->boy->admission_no]);
});

it('shows a teacher only what they teach, and no restricted learner', function (): void {
    $this->actingAs($this->teacher);
    expect(array_column(figures()['subjects'], 'key'))->toBe([$this->first->subject_id]);

    $this->girl->forceFill(['processing_restricted_at' => now()])->save();
    $this->actingAs($this->head);
    expect(array_column(figures()['genders'], 'key'))->toBe(['male']);
});

it('works from the screen and exports without names, and is closed to others', function (): void {
    Livewire::test(Screen::class)->set('levelId', $this->class->level_id)->set('termId', $this->term->id)->assertOk()->assertSee($this->boy->admission_no);
    $rows = app(ExportAnalytics::class)->handle($this->class->level, $this->term);
    expect(json_encode($rows))->not->toContain($this->boy->first_name);
    $this->get(route('analytics.export', [$this->class->level_id, $this->term->id]))->assertOk()->assertDownload('analytics.csv');

    $this->actingAs($this->bursar);
    Livewire::test(Screen::class)->assertForbidden();
});
