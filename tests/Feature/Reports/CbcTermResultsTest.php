<?php

declare(strict_types=1);

use App\Domain\Assessment\AssessmentType;
use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Reports\CbcTermResults;
use App\Domain\Reports\ReportWeights;
use App\Domain\School\Models\Term;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Support\Tenancy\Tenancy;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    Tenancy::set(Tenant::factory()->create()->id);
    $this->allocation = SubjectAllocation::factory()->create();
    $this->class = $this->allocation->classGroup;
    $this->term = Term::factory()->create(['academic_year_id' => $this->class->academic_year_id]);
    $this->scheme = GradingScheme::factory()->published()->create();
    $this->learner = Learner::factory()->create();
});

function sheet(AssessmentType $type, string $status = 'submitted'): Assessment
{
    $test = test();
    $assessment = Assessment::factory()->create(['allocation_id' => $test->allocation->id, 'term_id' => $test->term->id, 'grading_scheme_id' => $test->scheme->id, 'type' => $type]);
    $assessment->forceFill(['status' => $status])->save();

    return $assessment;
}

/** @param array<string, mixed> $values */
function mark(Assessment $sheet, ?string $score, array $values = []): void
{
    AssessmentResult::factory()->create($values + ['assessment_id' => $sheet->id, 'learner_id' => test()->learner->id, 'score' => $score, 'percent' => $score, 'level' => null, 'points' => null]);
}

function subjectResult(array $weights = ['mid_term' => 40, 'end_term' => 60]): array
{
    $test = test();

    return app(CbcTermResults::class)->for($test->class, $test->term, $weights)[$test->learner->id][0];
}

it('weighs the term as the grading engine does', function (): void {
    mark(sheet(AssessmentType::MidTerm), '40');
    mark(sheet(AssessmentType::EndTerm), '70');
    mark(sheet(AssessmentType::EndTerm), '80');

    // 40% of 40 and 60% of the end-term mean, 75.
    $expected = app(GradingEvaluator::class)->evaluate($this->scheme->definition, '61');

    expect(subjectResult())->toMatchArray(['status' => 'graded', 'percent' => '61', 'band' => $expected['band']]);
});

it('rescales when a kind did not run, and ignores drafts', function (): void {
    mark(sheet(AssessmentType::EndTerm), '70');
    mark(sheet(AssessmentType::MidTerm, 'draft'), '10');

    expect(subjectResult())->toMatchArray(['status' => 'graded', 'percent' => '70']);
});

it('is incomplete when the learner missed a kind that ran', function (array $values): void {
    mark(sheet(AssessmentType::MidTerm), null, $values);
    mark(sheet(AssessmentType::EndTerm), '70');

    expect(subjectResult())->toMatchArray(['status' => 'incomplete', 'percent' => null]);
})->with(['absent' => [['is_absent' => true]], 'blank' => [['level' => null]]]);

it('leaves out what a learner was excused from', function (): void {
    mark(sheet(AssessmentType::MidTerm), null, ['is_exempt' => true]);
    mark(sheet(AssessmentType::EndTerm), '70');

    expect(subjectResult())->toMatchArray(['status' => 'graded', 'percent' => '70']);
});

it('shows the latest level when only levels were recorded', function (): void {
    mark(sheet(AssessmentType::Formative), null, ['level' => 'LOW', 'points' => '1']);

    expect(subjectResult())->toMatchArray(['status' => 'level', 'band' => 'LOW', 'percent' => null]);
});

it('accepts only weights that total 100', function (): void {
    expect(ReportWeights::parse('mid_term:40,end_term:60'))->toBe(['mid_term' => 40, 'end_term' => 60])
        ->and(ReportWeights::parse('mid_term:40,end_term:50'))->toBe([])
        ->and(ReportWeights::parse('formative:100'))->toBe([])
        ->and(ReportWeights::format(['end_term' => '60', 'mid_term' => '40', 'opener' => '']))->toBe('mid_term:40,end_term:60')
        ->and(fn () => app(SetTenantSetting::class)->handle(SettingCatalogue::REPORT_CBC_WEIGHTS, 'mid_term:40'))->toThrow(ValidationException::class);
});
