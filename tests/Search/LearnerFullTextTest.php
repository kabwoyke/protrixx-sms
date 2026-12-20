<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Learners\LearnerSearch;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;

afterEach(fn () => Tenancy::clear());

it('finds a learner by words in any order, middle name included, in this school only', function (): void {
    $a = Tenant::factory()->create();
    $b = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($a);
    $name = ['first_name' => 'Jane', 'middle_name' => 'Wanjiku', 'last_name' => 'Otieno'];
    Tenancy::run($b->id, fn () => Learner::factory()->create($name));

    Tenancy::set($a->id);
    $user = User::factory()->create();
    SchoolMembership::factory()->create(['user_id' => $user->id]);
    $user->assignRole('Registrar');
    $this->actingAs($user);
    $jane = Learner::factory()->create($name);
    Learner::factory()->create(['first_name' => 'Jane', 'middle_name' => null, 'last_name' => 'Kamau']);

    foreach (['Otieno Wanjiku', 'Wanjiku Jane'] as $term) {
        expect(app(LearnerSearch::class)->paginate($term, [])->pluck('id')->all())->toBe([$jane->id], $term);
    }
});
