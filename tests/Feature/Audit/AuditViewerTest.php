<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Actions\SaveRole;
use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Audit\Index;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create(['slug' => 'viewer-a']);
    $this->b = Tenant::factory()->create(['slug' => 'viewer-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);
    $this->head = User::factory()->create(['name' => 'Grace Head']);
    $this->teacher = User::factory()->create();
    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'viewer-a']);
    SchoolMembership::factory()->create(['user_id' => $this->head->id]);
    SchoolMembership::factory()->create(['user_id' => $this->teacher->id]);
    $this->head->assignRole('Principal');
    $this->teacher->assignRole('Class Teacher');

    $record = fn (string $action, ?string $tenant = null) => app(RecordAudit::class)->handle($action, actor: AuditActor::user($this->head->id), tenantId: $tenant ?? $this->a->id, ip: '203.0.113.5');
    $record('alpha.one');
    $record('alpha.two');
    $record('beta.one');
    $record('secret.of.b', $this->b->id);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

it('shows this school\'s entries with the actor\'s name, and never another school\'s', function (): void {
    $this->actingAs($this->head);

    Livewire::test(Index::class)->assertSee('alpha.one')->assertSee('beta.one')->assertSee('Grace Head')->assertDontSee('secret.of.b');
});

it('filters by what the action starts with', function (): void {
    $this->actingAs($this->head);

    Livewire::test(Index::class)->set('action', 'alpha.')->assertSee('alpha.one')->assertSee('alpha.two')->assertDontSee('beta.one');
});

it('treats percent and underscore in the filter as plain text', function (): void {
    $this->actingAs($this->head);

    Livewire::test(Index::class)->set('action', '%')->assertDontSee('alpha.one')->assertSee(__('ui.audit.empty'));
});

it('filters by date in Nairobi time and ignores nonsense dates', function (): void {
    $this->actingAs($this->head);

    Livewire::test(Index::class)->set('from', now()->addDay()->format('Y-m-d'))->assertSee(__('ui.audit.empty'));
    Livewire::test(Index::class)->set('to', now()->subDays(2)->format('Y-m-d'))->assertSee(__('ui.audit.empty'));
    Livewire::test(Index::class)->set('from', 'not-a-date')->assertSee('alpha.one');
    Livewire::test(Index::class)->set('from', now()->subDay()->format('Y-m-d'))->set('to', now()->addDay()->format('Y-m-d'))->assertSee('alpha.one');
});

it('is closed to people without the ability, in the page and in the component', function (): void {
    $this->actingAs($this->teacher);

    $this->get('http://viewer-a.localhost/audit')->assertForbidden();
    Livewire::test(Index::class)->assertForbidden();
});

describe('CSV export', function (): void {
    it('downloads this school\'s rows and records the export itself', function (): void {
        $response = $this->actingAs($this->head)->get('http://viewer-a.localhost/audit/export?action=alpha.');

        $response->assertOk()->assertDownload();
        $csv = $response->streamedContent();

        expect($csv)->toContain('alpha.one')->toContain('alpha.two')->not->toContain('beta.one')->not->toContain('secret.of.b')
            ->and(explode("\n", trim($csv))[0])->toStartWith('time,actor_type,actor_id');
        expect(AuditLog::query()->where('action', 'audit.exported')->sole()->after)->toBe(['action' => 'alpha.']);
    });

    it('defuses spreadsheet formulas in the action column', function (): void {
        app(RecordAudit::class)->handle('=HYPERLINK("http://evil")', tenantId: $this->a->id);

        $csv = $this->actingAs($this->head)->get('http://viewer-a.localhost/audit/export')->streamedContent();

        expect($csv)->toContain("\"'=HYPERLINK")->not->toContain(',=HYPERLINK');
    });

    it('needs the export ability, not just the view ability', function (): void {
        $viewer = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $viewer->id]);
        $role = app(SaveRole::class)->handle(null, 'Auditor', [PermissionCatalogue::AUDIT_VIEW]);
        $viewer->assignRole($role);

        $this->actingAs($viewer)->get('http://viewer-a.localhost/audit')->assertOk();
        $this->actingAs($viewer)->get('http://viewer-a.localhost/audit/export')->assertForbidden();
    });

    it('is not reachable by a guest', function (): void {
        $this->get('http://viewer-a.localhost/audit/export')->assertRedirect('http://viewer-a.localhost/login');
    });
});

it('has no way to change a row from the screen: rows are still immutable in the database', function (): void {
    $id = AuditLog::query()->firstOrFail()->id;

    expect(fn () => DB::table('audit_logs')->where('id', $id)->delete())->toThrow(QueryException::class);
});
