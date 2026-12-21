<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Reports\Actions\BuildLearnerDocument;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\URL;
use Spatie\LaravelPdf\Facades\Pdf;

beforeEach(function (): void {
    $school = Tenant::factory()->create(['slug' => 'papers-a']);
    (new ProvisionSchoolRoles)->handle($school);
    Tenancy::set($school->id);
    URL::defaults(['school' => $school->slug]);
    foreach (['Principal' => 'head', 'Class Teacher' => 'teacher'] as $role => $key) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->{$key} = $user;
    }
    $this->learner = Learner::factory()->create(['admission_no' => 'P1']);
    $this->actingAs($this->head);
});

function document(string $kind): string
{
    $built = app(BuildLearnerDocument::class)->handle(test()->learner, $kind);

    return view($built['view'], $built['data'])->render();
}

it('writes a transcript for anyone on the roll, and letters only for someone who has left', function (): void {
    expect(document('transcript'))->toContain('P1', 'Transcript', 'Muhtasari')->not->toContain('ui.');
    $this->get(route('learners.document-pdf', [$this->learner->id, 'leaving']))->assertNotFound();

    $this->learner->forceFill(['status' => 'transferred'])->save();
    expect(document('transfer'))->toContain('is transferring')->not->toContain('ui.')
        ->and(document('leaving'))->toContain('has left');
});

it('is downloadable only with the ability, and never for a restricted learner', function (): void {
    Pdf::fake();
    $url = route('learners.document-pdf', [$this->learner->id, 'transcript']);
    $this->get($url)->assertOk();
    $this->get(route('learners.show', $this->learner->id))->assertOk()->assertSee($url);

    $this->actingAs($this->teacher)->get($url)->assertForbidden();

    $this->learner->forceFill(['processing_restricted_at' => now()])->save();
    $this->actingAs($this->head)->get($url)->assertNotFound();
});
