<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\AssessmentType;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\Models\LearnerComment;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Reports\Actions\ChangeReportStatus;
use App\Domain\Reports\Actions\GenerateReports;
use App\Domain\Reports\Actions\SaveReportRemark;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\ReportStatus;
use App\Domain\School\Models\Term;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Context;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'reports-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);

    foreach (['Principal' => 'head', 'Class Teacher' => 'teacher', 'Subject Teacher' => 'other'] as $role => $key) {
        $user = User::factory()->create();
        $membership = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->{$key} = $user;
        $this->{$key.'Membership'} = $membership;
    }

    $this->allocation = SubjectAllocation::factory()->create();
    $this->class = $this->allocation->classGroup;
    $this->class->update(['class_teacher_membership_id' => $this->teacherMembership->id]);
    $this->term = Term::factory()->create(['academic_year_id' => $this->class->academic_year_id]);
    $this->scheme = GradingScheme::factory()->published()->create();
    $this->learner = Learner::factory()->create();
    Enrolment::factory()->create(['learner_id' => $this->learner->id, 'class_group_id' => $this->class->id, 'academic_year_id' => $this->class->academic_year_id, 'started_on' => $this->term->starts_on]);

    $this->sheet = Assessment::factory()->create(['allocation_id' => $this->allocation->id, 'term_id' => $this->term->id, 'grading_scheme_id' => $this->scheme->id, 'type' => AssessmentType::EndTerm]);
    $this->sheet->forceFill(['status' => 'submitted'])->save();
    $this->result = AssessmentResult::factory()->create(['assessment_id' => $this->sheet->id, 'learner_id' => $this->learner->id, 'score' => '70', 'percent' => '70', 'level' => 'HIGH', 'points' => '2']);

    $this->actingAs($this->head);
    app(SetTenantSetting::class)->handle(SettingCatalogue::REPORT_CBC_WEIGHTS, 'end_term:100');
});

function generate(): Report
{
    $run = app(GenerateReports::class)->handle(test()->class, test()->term);

    return Report::query()->with('run')->where('report_run_id', $run->id)->sole();
}

it('keeps what a report printed when marks change, until it is made again', function (): void {
    $report = generate();
    expect($report->snapshot['subjects'][0])->toMatchArray(['percent' => '70', 'band' => 'HIGH'])
        ->and($report->snapshot['schemes'][0]['version'])->toBe(1)
        ->and($report->status)->toBe(ReportStatus::Draft);

    $this->result->update(['score' => '20', 'percent' => '20']);
    expect($report->fresh()->snapshot['subjects'][0]['percent'])->toBe('70')
        ->and(generate()->snapshot['subjects'][0]['percent'])->toBe('20');
});

it('goes remark, signature, release, in that order', function (): void {
    $report = generate();
    $status = app(ChangeReportStatus::class);

    expect($status->sign($report->run))->toBe(0)->and($status->publish($report->run))->toBe(0);

    $this->actingAs($this->teacher);
    app(SaveReportRemark::class)->handle($report, 'Works hard.');
    expect(LearnerComment::query()->sole()->body)->toBe('Works hard.')
        ->and($report->fresh()->status)->toBe(ReportStatus::Remarked)
        ->and(fn () => $status->sign($report->run))->toThrow(AuthorizationException::class);

    $this->actingAs($this->head);
    expect($status->sign($report->run, null, 'Well done.'))->toBe(1)
        ->and(fn () => app(SaveReportRemark::class)->handle($report, 'Changed'))->toThrow(ValidationException::class)
        ->and($status->publish($report->run))->toBe(1);

    // Released: making them again leaves it alone.
    $this->result->update(['score' => '20', 'percent' => '20']);
    expect(generate()->snapshot['subjects'][0]['percent'])->toBe('70')
        ->and($status->unpublish($report->run))->toBe(1)
        ->and(generate())->status->toBe(ReportStatus::Remarked)->signed_at->toBeNull();
});

it('will not report on unfinished mark sheets or without weights', function (): void {
    $this->sheet->forceFill(['status' => 'draft'])->save();
    expect(fn () => generate())->toThrow(ValidationException::class);

    $this->sheet->forceFill(['status' => 'submitted'])->save();
    app(SetTenantSetting::class)->handle(SettingCatalogue::REPORT_CBC_WEIGHTS, '');
    expect(fn () => generate())->toThrow(ValidationException::class);
});

it('keeps other teachers out, leaves restricted learners out and refuses support sessions', function (): void {
    $report = generate();

    $this->actingAs($this->other);
    expect(fn () => app(SaveReportRemark::class)->handle($report, 'x'))->toThrow(AuthorizationException::class)
        ->and(fn () => app(GenerateReports::class)->handle($this->class, $this->term))->toThrow(AuthorizationException::class);

    $this->actingAs($this->teacher);
    $this->class->update(['class_teacher_membership_id' => null]);
    expect(fn () => app(SaveReportRemark::class)->handle($report, 'x'))->toThrow(ModelNotFoundException::class);

    $this->actingAs($this->head);
    Context::add('impersonator_id', 'support');
    expect(fn () => app(ChangeReportStatus::class)->sign($report->run))->toThrow(HttpException::class);
    Context::forget('impersonator_id');

    $this->learner->forceFill(['processing_restricted_at' => now()])->save();
    expect(fn () => generate())->toThrow(ValidationException::class);
});
