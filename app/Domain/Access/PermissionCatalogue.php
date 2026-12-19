<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Domain\Access\Models\Permission;

/**
 * Every ability the product knows, as `resource:action` strings (PLAN section 3). One list for
 * all schools; what a school's roles hold is its own business. A new module adds its abilities
 * here, in its own group, in the same change that introduces the screens they protect.
 */
final class PermissionCatalogue
{
    public const GUARD = 'web';

    public const AUDIT_VIEW = 'audit:view';

    public const AUDIT_EXPORT = 'audit:export';

    public const ROLES_VIEW = 'roles:view';

    public const ROLES_MANAGE = 'roles:manage';

    public const MEMBERS_VIEW = 'members:view';

    public const MEMBERS_MANAGE = 'members:manage';

    public const SCHOOL_MANAGE = 'school:manage';

    public const SETTINGS_MANAGE = 'settings:manage';

    public const ACADEMIC_YEAR_MANAGE = 'academic-year:manage';

    public const LEARNERS_VIEW = 'learners:view';

    /** Without this, learners:view reaches only the classes a person is class teacher of. */
    public const LEARNERS_VIEW_ALL = 'learners:view-all';

    public const LEARNERS_MANAGE = 'learners:manage';

    public const LEARNERS_MEDICAL = 'learners:medical';

    public const GUARDIANS_MANAGE = 'guardians:manage';

    public const ADMISSIONS_MANAGE = 'admissions:manage';

    public const CLASSES_VIEW = 'classes:view';

    public const CLASSES_MANAGE = 'classes:manage';

    public const LIFECYCLE_MANAGE = 'lifecycle:manage';

    public const STAFF_VIEW = 'staff:view';

    public const STAFF_MANAGE = 'staff:manage';

    public const IMPORTS_RUN = 'imports:run';

    public const CONSENT_MANAGE = 'consent:manage';

    public const DSR_MANAGE = 'dsr:manage';

    public const DASHBOARD_LEADERSHIP = 'dashboard:leadership';

    public const DASHBOARD_TEACHING = 'dashboard:teaching';

    public const DASHBOARD_FINANCE = 'dashboard:finance';

    public const DASHBOARD_ADMINISTRATION = 'dashboard:administration';

    /**
     * Grouped for the role editor: group key => abilities.
     *
     * @return array<string, list<string>>
     */
    public static function groups(): array
    {
        return [
            'school' => [self::SCHOOL_MANAGE, self::SETTINGS_MANAGE, self::ACADEMIC_YEAR_MANAGE],
            'people' => [self::MEMBERS_VIEW, self::MEMBERS_MANAGE, self::ROLES_VIEW, self::ROLES_MANAGE],
            'learners' => [self::LEARNERS_VIEW, self::LEARNERS_VIEW_ALL, self::LEARNERS_MANAGE, self::LEARNERS_MEDICAL, self::GUARDIANS_MANAGE, self::ADMISSIONS_MANAGE, self::LIFECYCLE_MANAGE],
            'classes' => [self::CLASSES_VIEW, self::CLASSES_MANAGE],
            'staff' => [self::STAFF_VIEW, self::STAFF_MANAGE],
            'data' => [self::IMPORTS_RUN, self::CONSENT_MANAGE, self::DSR_MANAGE],
            'oversight' => [self::AUDIT_VIEW, self::AUDIT_EXPORT],
            'dashboards' => [self::DASHBOARD_LEADERSHIP, self::DASHBOARD_TEACHING, self::DASHBOARD_FINANCE, self::DASHBOARD_ADMINISTRATION],
        ];
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_merge(...array_values(self::groups()));
    }

    public static function exists(string $name): bool
    {
        return in_array($name, self::all(), true);
    }

    /** Makes sure every ability exists as a row. Safe to repeat; never removes anything. */
    public static function sync(): void
    {
        foreach (self::all() as $name) {
            Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
        }
    }
}
