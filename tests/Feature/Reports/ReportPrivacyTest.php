<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Privacy\Actions\EraseLearner;
use App\Domain\Privacy\Actions\ExportLearnerData;
use App\Domain\Privacy\Models\DataSubjectRequest;
use App\Domain\Privacy\RequestType;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\ReportFiles;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Storage;

it('gives a family their report cards, and erasure removes the rows and the files', function (): void {
    $school = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($school);
    Tenancy::set($school->id);
    Storage::fake(ReportFiles::DISK);
    $head = User::factory()->create();
    SchoolMembership::factory()->create(['user_id' => $head->id]);
    $head->assignRole('Principal');
    $this->actingAs($head);

    $learner = Learner::factory()->create(['admission_no' => 'E1']);
    Storage::disk(ReportFiles::DISK)->put('tenants/x/e1.pdf', '%PDF test');
    Report::factory()->create(['learner_id' => $learner->id, 'file_path' => 'tenants/x/e1.pdf', 'head_remark' => 'Well done.']);

    expect(app(ExportLearnerData::class)->handle($learner)['report_cards'])->toHaveCount(1);

    $request = DataSubjectRequest::factory()->create(['learner_id' => $learner->id, 'type' => RequestType::Erase]);
    app(EraseLearner::class)->handle($request, 'E1');

    expect(Report::query()->count())->toBe(0);
    Storage::disk(ReportFiles::DISK)->assertMissing('tenants/x/e1.pdf');
});
