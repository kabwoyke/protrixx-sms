<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Domain\Access\PermissionCatalogue as P;

/**
 * The roles a new school starts with (PLAN section 3), as data. Each school gets its own copy
 * and may rename, extend or trim it. Family roles are here so portals can attach later; they hold
 * nothing yet.
 */
final class RoleTemplates
{
    /**
     * key => [English name, abilities]
     *
     * @return array<string, array{name: string, permissions: list<string>}>
     */
    public static function all(): array
    {
        return [
            'principal' => ['name' => 'Principal', 'permissions' => P::all()],
            'proprietor' => ['name' => 'Proprietor', 'permissions' => [P::DASHBOARD_LEADERSHIP, P::AUDIT_VIEW, P::MEMBERS_VIEW, P::ROLES_VIEW, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::CLASSES_VIEW, P::STAFF_VIEW]],
            'deputy_principal' => ['name' => 'Deputy Principal', 'permissions' => [P::DASHBOARD_LEADERSHIP, P::AUDIT_VIEW, P::MEMBERS_VIEW, P::ROLES_VIEW, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::CLASSES_VIEW, P::STAFF_VIEW]],
            'director_of_studies' => ['name' => 'Director of Studies', 'permissions' => [P::DASHBOARD_LEADERSHIP, P::DASHBOARD_TEACHING, P::ACADEMIC_YEAR_MANAGE, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::CLASSES_VIEW, P::CLASSES_MANAGE, P::LIFECYCLE_MANAGE]],
            'bom_member' => ['name' => 'BoM Member', 'permissions' => [P::DASHBOARD_LEADERSHIP]],
            'class_teacher' => ['name' => 'Class Teacher', 'permissions' => [P::DASHBOARD_TEACHING, P::LEARNERS_VIEW, P::CLASSES_VIEW]],
            'subject_teacher' => ['name' => 'Subject Teacher', 'permissions' => [P::DASHBOARD_TEACHING]],
            'hod' => ['name' => 'Head of Department', 'permissions' => [P::DASHBOARD_TEACHING]],
            'registrar' => ['name' => 'Registrar', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::MEMBERS_VIEW, P::MEMBERS_MANAGE, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::LEARNERS_MANAGE, P::GUARDIANS_MANAGE, P::ADMISSIONS_MANAGE, P::CLASSES_VIEW, P::CLASSES_MANAGE, P::LIFECYCLE_MANAGE, P::IMPORTS_RUN, P::CONSENT_MANAGE]],
            'bursar' => ['name' => 'Bursar', 'permissions' => [P::DASHBOARD_FINANCE]],
            'librarian' => ['name' => 'Librarian', 'permissions' => [P::DASHBOARD_ADMINISTRATION]],
            'nurse' => ['name' => 'Nurse', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::LEARNERS_MEDICAL]],
            'boarding_master' => ['name' => 'Boarding Master', 'permissions' => [P::DASHBOARD_ADMINISTRATION]],
            'transport_manager' => ['name' => 'Transport Manager', 'permissions' => [P::DASHBOARD_ADMINISTRATION]],
            'storekeeper' => ['name' => 'Storekeeper', 'permissions' => [P::DASHBOARD_ADMINISTRATION]],
            'hr' => ['name' => 'HR Officer', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::MEMBERS_VIEW, P::MEMBERS_MANAGE, P::STAFF_VIEW, P::STAFF_MANAGE]],
            'parent' => ['name' => 'Parent / Guardian', 'permissions' => []],
            'learner' => ['name' => 'Learner', 'permissions' => []],
        ];
    }
}
