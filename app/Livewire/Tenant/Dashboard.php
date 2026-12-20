<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Timetable\TeacherHome;
use App\Models\User;
use App\Support\Navigation\StaffNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * The school home. What it shows depends only on what the person's roles allow: a bursar, a class
 * teacher and a principal each get their own first screen. A panel whose module has not
 * arrived says so rather than showing invented numbers.
 */
class Dashboard extends Component
{
    public function render(TeacherHome $teacher): View
    {
        $user = Auth::guard('web')->user();
        abort_unless($user instanceof User, 403);

        $school = Tenant::current();
        $panels = StaffNavigation::dashboards($user);

        return view('livewire.tenant.dashboard', [
            'school' => $school,
            'user' => $user,
            'panels' => $panels,
            'teaching' => in_array('teaching', $panels, true) ? $teacher->for($user) : null,
            'setupNeeded' => ! $school->isOnboarded() && Gate::allows(PermissionCatalogue::SCHOOL_MANAGE),
            'shortcuts' => collect(StaffNavigation::for($user, $school))->reject(fn (array $item): bool => in_array($item['key'], ['home', 'onboarding'], true))->values()->all(),
        ])->title(__('ui.nav.home'));
    }
}
