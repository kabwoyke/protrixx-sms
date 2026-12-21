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
            'proprietor' => ['name' => 'Proprietor', 'permissions' => [P::DASHBOARD_LEADERSHIP, P::AUDIT_VIEW, P::MEMBERS_VIEW, P::ROLES_VIEW, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::CLASSES_VIEW, P::STAFF_VIEW, P::CALENDAR_VIEW, P::ANALYTICS_VIEW]],
            'deputy_principal' => ['name' => 'Deputy Principal', 'permissions' => [P::DASHBOARD_LEADERSHIP, P::AUDIT_VIEW, P::MEMBERS_VIEW, P::ROLES_VIEW, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::CLASSES_VIEW, P::STAFF_VIEW, P::CURRICULUM_VIEW, P::TIMETABLE_VIEW, P::CALENDAR_VIEW, P::CALENDAR_MANAGE, P::REPORTS_SIGN, P::REPORTS_MANAGE, P::ANALYTICS_VIEW]],
            'director_of_studies' => ['name' => 'Director of Studies', 'permissions' => [P::DASHBOARD_LEADERSHIP, P::DASHBOARD_TEACHING, P::ACADEMIC_YEAR_MANAGE, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::CLASSES_VIEW, P::CLASSES_MANAGE, P::LIFECYCLE_MANAGE, P::CURRICULUM_VIEW, P::CURRICULUM_MANAGE, P::SELECTIONS_MANAGE, P::ALLOCATIONS_MANAGE, P::TIMETABLE_VIEW, P::TIMETABLE_MANAGE, P::CALENDAR_VIEW, P::CALENDAR_MANAGE, P::GRADING_MANAGE, P::ASSESSMENTS_ENTER, P::ASSESSMENTS_MANAGE, P::REPORTS_PREPARE, P::REPORTS_MANAGE, P::ANALYTICS_VIEW]],
            'bom_member' => ['name' => 'BoM Member', 'permissions' => [P::DASHBOARD_LEADERSHIP, P::CALENDAR_VIEW]],
            'class_teacher' => ['name' => 'Class Teacher', 'permissions' => [P::DASHBOARD_TEACHING, P::LEARNERS_VIEW, P::CLASSES_VIEW, P::TIMETABLE_VIEW, P::CALENDAR_VIEW, P::ASSESSMENTS_ENTER, P::REPORTS_PREPARE, P::ANALYTICS_VIEW]],
            'subject_teacher' => ['name' => 'Subject Teacher', 'permissions' => [P::DASHBOARD_TEACHING, P::TIMETABLE_VIEW, P::CALENDAR_VIEW, P::ASSESSMENTS_ENTER, P::ANALYTICS_VIEW]],
            'hod' => ['name' => 'Head of Department', 'permissions' => [P::DASHBOARD_TEACHING, P::CURRICULUM_VIEW, P::TIMETABLE_VIEW, P::CALENDAR_VIEW, P::ASSESSMENTS_ENTER, P::ASSESSMENTS_MANAGE, P::ANALYTICS_VIEW]],
            'registrar' => ['name' => 'Registrar', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::MEMBERS_VIEW, P::MEMBERS_MANAGE, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::LEARNERS_MANAGE, P::GUARDIANS_MANAGE, P::ADMISSIONS_MANAGE, P::CLASSES_VIEW, P::CLASSES_MANAGE, P::LIFECYCLE_MANAGE, P::IMPORTS_RUN, P::CONSENT_MANAGE, P::SELECTIONS_MANAGE, P::CALENDAR_VIEW]],
            'bursar' => ['name' => 'Bursar', 'permissions' => [P::DASHBOARD_FINANCE, P::CALENDAR_VIEW]],
            'librarian' => ['name' => 'Librarian', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::CALENDAR_VIEW]],
            'nurse' => ['name' => 'Nurse', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::LEARNERS_VIEW, P::LEARNERS_VIEW_ALL, P::LEARNERS_MEDICAL, P::CALENDAR_VIEW]],
            'boarding_master' => ['name' => 'Boarding Master', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::CALENDAR_VIEW]],
            'transport_manager' => ['name' => 'Transport Manager', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::CALENDAR_VIEW]],
            'storekeeper' => ['name' => 'Storekeeper', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::CALENDAR_VIEW]],
            'hr' => ['name' => 'HR Officer', 'permissions' => [P::DASHBOARD_ADMINISTRATION, P::MEMBERS_VIEW, P::MEMBERS_MANAGE, P::STAFF_VIEW, P::STAFF_MANAGE, P::CALENDAR_VIEW]],
            'parent' => ['name' => 'Parent / Guardian', 'permissions' => []],
            'learner' => ['name' => 'Learner', 'permissions' => []],
        ];
    }
}
