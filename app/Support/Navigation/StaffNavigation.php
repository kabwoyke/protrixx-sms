<?php

declare(strict_types=1);

namespace App\Support\Navigation;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;

/**
 * What a signed-in staff member sees in the menu, decided by the abilities their roles hold. This
 * only hides links: every page and action checks the ability again on the server. A module adds
 * its entries here in the change that introduces its pages.
 */
final class StaffNavigation
{
    /**
     * @return list<array{key: string, route: string, icon: string}>
     */
    public static function for(User $user, Tenant $school): array
    {
        $items = [['key' => 'home', 'route' => 'tenant.home', 'icon' => 'home', 'any' => []]];

        if (! $school->isOnboarded()) {
            $items[] = ['key' => 'onboarding', 'route' => 'onboarding', 'icon' => 'clipboard', 'any' => [P::SCHOOL_MANAGE]];
        }

        $items[] = ['key' => 'learners', 'route' => 'learners.index', 'icon' => 'users', 'any' => [P::LEARNERS_VIEW]];
        $items[] = ['key' => 'admissions', 'route' => 'admissions.index', 'icon' => 'users', 'any' => [P::ADMISSIONS_MANAGE]];
        $items[] = ['key' => 'classes', 'route' => 'classes.index', 'icon' => 'users', 'any' => [P::CLASSES_VIEW, P::CLASSES_MANAGE]];
        $items[] = ['key' => 'subjects', 'route' => 'subjects.index', 'icon' => 'clipboard', 'any' => [P::CURRICULUM_VIEW, P::CURRICULUM_MANAGE]];
        $items[] = ['key' => 'allocations', 'route' => 'allocations.index', 'icon' => 'clipboard', 'any' => [P::ALLOCATIONS_MANAGE, P::CURRICULUM_VIEW]];
        $items[] = ['key' => 'timetable', 'route' => 'timetable.index', 'icon' => 'clipboard', 'any' => [P::TIMETABLE_VIEW, P::TIMETABLE_MANAGE]];
        $items[] = ['key' => 'calendar', 'route' => 'calendar.index', 'icon' => 'clock', 'any' => [P::CALENDAR_VIEW, P::CALENDAR_MANAGE]];
        $items[] = ['key' => 'assessments', 'route' => 'assessments.index', 'icon' => 'clipboard', 'any' => [P::ASSESSMENTS_ENTER, P::ASSESSMENTS_MANAGE]];
        $items[] = ['key' => 'reports', 'route' => 'reports.index', 'icon' => 'clipboard', 'any' => [P::REPORTS_PREPARE, P::REPORTS_SIGN, P::REPORTS_MANAGE]];
        $items[] = ['key' => 'analytics', 'route' => 'analytics.index', 'icon' => 'clipboard', 'any' => [P::ANALYTICS_VIEW]];
        $items[] = ['key' => 'grading', 'route' => 'grading.index', 'icon' => 'clipboard', 'any' => [P::CURRICULUM_VIEW, P::GRADING_MANAGE]];
        $items[] = ['key' => 'imports', 'route' => 'imports.index', 'icon' => 'transfer', 'any' => [P::IMPORTS_RUN]];
        $items[] = ['key' => 'privacy', 'route' => 'privacy.index', 'icon' => 'shield', 'any' => [P::DSR_MANAGE]];
        $items[] = ['key' => 'members', 'route' => 'members.index', 'icon' => 'users', 'any' => [P::MEMBERS_VIEW, P::MEMBERS_MANAGE]];
        $items[] = ['key' => 'staff', 'route' => 'staff.index', 'icon' => 'users', 'any' => [P::STAFF_VIEW, P::STAFF_MANAGE]];
        $items[] = ['key' => 'roles', 'route' => 'roles.index', 'icon' => 'shield', 'any' => [P::ROLES_VIEW, P::ROLES_MANAGE]];
        $items[] = ['key' => 'settings', 'route' => 'settings.index', 'icon' => 'cog', 'any' => [P::SETTINGS_MANAGE]];
        $items[] = ['key' => 'audit', 'route' => 'audit.index', 'icon' => 'clock', 'any' => [P::AUDIT_VIEW]];

        $visible = [];
        foreach ($items as $item) {
            if ($item['any'] === [] || self::holdsAny($user, $item['any'])) {
                $visible[] = ['key' => $item['key'], 'route' => $item['route'], 'icon' => $item['icon']];
            }
        }

        return $visible;
    }

    /**
     * The home-screen panels, one per dashboard ability the person holds, in a fixed order.
     *
     * @return list<string> panel keys: leadership, teaching, finance, administration
     */
    public static function dashboards(User $user): array
    {
        $panels = [];
        foreach (['leadership' => P::DASHBOARD_LEADERSHIP, 'teaching' => P::DASHBOARD_TEACHING, 'finance' => P::DASHBOARD_FINANCE, 'administration' => P::DASHBOARD_ADMINISTRATION] as $key => $ability) {
            if ($user->can($ability)) {
                $panels[] = $key;
            }
        }

        return $panels;
    }

    /**
     * @param  list<string>  $abilities
     */
    private static function holdsAny(User $user, array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if ($user->can($ability)) {
                return true;
            }
        }

        return false;
    }
}
