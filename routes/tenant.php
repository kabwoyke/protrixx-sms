<?php

declare(strict_types=1);

use App\Domain\Reports\Actions\BuildLearnerDocument;
use App\Http\Controllers\AdmissionLetterController;
use App\Http\Controllers\AnalyticsExportController;
use App\Http\Controllers\Api\V1\AssessmentSyncController;
use App\Http\Controllers\ArchiveExportController;
use App\Http\Controllers\AuditExportController;
use App\Http\Controllers\CalendarTemplateController;
use App\Http\Controllers\ClassIdCardsController;
use App\Http\Controllers\ExamResultsExportController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\LearnerDocumentController;
use App\Http\Controllers\LearnerDocumentPdfController;
use App\Http\Controllers\LearnerIdCardController;
use App\Http\Controllers\LearnerPhotoController;
use App\Http\Controllers\LearnerSheetController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\NationalResultsTemplateController;
use App\Http\Controllers\ReportCardController;
use App\Http\Controllers\ReportZipController;
use App\Http\Controllers\SchoolLogoController;
use App\Http\Controllers\TimetablePrintController;
use App\Http\Middleware\EnsureSchoolMember;
use App\Http\Middleware\RequireTwoFactorForAdmins;
use App\Livewire\Tenant\Account\Devices;
use App\Livewire\Tenant\Account\Security;
use App\Livewire\Tenant\Admissions\Form as AdmissionsForm;
use App\Livewire\Tenant\Admissions\Index as AdmissionsIndex;
use App\Livewire\Tenant\Admissions\Show as AdmissionsShow;
use App\Livewire\Tenant\Assessment\Archive as AssessmentArchive;
use App\Livewire\Tenant\Assessment\Assessments as AssessmentsIndex;
use App\Livewire\Tenant\Assessment\CommentBank as AssessmentCommentBank;
use App\Livewire\Tenant\Assessment\ExamResultsPage as AssessmentExamResults;
use App\Livewire\Tenant\Assessment\Exams as AssessmentExams;
use App\Livewire\Tenant\Assessment\ExamSetup as AssessmentExamSetup;
use App\Livewire\Tenant\Assessment\Marks as AssessmentMarks;
use App\Livewire\Tenant\Assessment\NationalResults as AssessmentNationalResults;
use App\Livewire\Tenant\Assessment\Progress as AssessmentProgress;
use App\Livewire\Tenant\Assessment\Ratings as AssessmentRatings;
use App\Livewire\Tenant\Assessment\Schemes as AssessmentSchemes;
use App\Livewire\Tenant\Audit\Index as AuditIndex;
use App\Livewire\Tenant\Auth\ForgotPassword;
use App\Livewire\Tenant\Auth\Login;
use App\Livewire\Tenant\Auth\ResetPassword;
use App\Livewire\Tenant\Calendar\Index as CalendarIndex;
use App\Livewire\Tenant\Classes\Index as ClassesIndex;
use App\Livewire\Tenant\Classes\Rollover as ClassesRollover;
use App\Livewire\Tenant\Classes\Show as ClassesShow;
use App\Livewire\Tenant\Curriculum\Allocations as CurriculumAllocations;
use App\Livewire\Tenant\Curriculum\Pathways as CurriculumPathways;
use App\Livewire\Tenant\Curriculum\Subjects as CurriculumSubjects;
use App\Livewire\Tenant\Dashboard;
use App\Livewire\Tenant\Imports\Index as ImportsIndex;
use App\Livewire\Tenant\Imports\Show as ImportsShow;
use App\Livewire\Tenant\Learners\Form as LearnersForm;
use App\Livewire\Tenant\Learners\Index as LearnersIndex;
use App\Livewire\Tenant\Learners\Show as LearnersShow;
use App\Livewire\Tenant\Members\Index as MembersIndex;
use App\Livewire\Tenant\Onboarding\Wizard as OnboardingWizard;
use App\Livewire\Tenant\Privacy\Index as PrivacyIndex;
use App\Livewire\Tenant\Reports\Analytics as ReportsAnalytics;
use App\Livewire\Tenant\Reports\Index as ReportsIndex;
use App\Livewire\Tenant\Reports\Show as ReportsShow;
use App\Livewire\Tenant\Roles\Edit as RolesEdit;
use App\Livewire\Tenant\Roles\Index as RolesIndex;
use App\Livewire\Tenant\Settings\Index as SettingsIndex;
use App\Livewire\Tenant\Staff\Index as StaffIndex;
use App\Livewire\Tenant\Staff\Invite as StaffInvite;
use App\Livewire\Tenant\Staff\Show as StaffShow;
use App\Livewire\Tenant\Timetable\Editor as TimetableEditor;
use App\Livewire\Tenant\Timetable\Setup as TimetableSetup;
use Illuminate\Support\Facades\Route;

/*
 * Routes served on a school's own subdomain. Loaded by bootstrap/app.php inside the web
 * group, so ResolveTenant has already set the tenant before anything here runs. Every route
 * needs permission middleware or an entry in the public-route allowlist (PublicRoutesTest).
 */
Route::domain('{school}.'.config('protrixx.central_domain'))->group(function (): void {
    // The one-time link from the Protrixx console. Token-gated, single-use, rate limited.
    Route::get('/impersonate/{token}', [ImpersonationController::class, 'consume'])->middleware('throttle:10,1')->name('impersonation.consume');

    Route::middleware('guest')->group(function (): void {
        Route::livewire('/login', Login::class)->name('login');
        Route::livewire('/forgot-password', ForgotPassword::class)->name('password.request');
        Route::livewire('/reset-password/{token}', ResetPassword::class)->name('password.reset');
    });

    Route::middleware(['auth', EnsureSchoolMember::class, RequireTwoFactorForAdmins::class])->group(function (): void {
        Route::livewire('/', Dashboard::class)->name('tenant.home');
        Route::livewire('/account/devices', Devices::class)->name('account.devices');
        Route::livewire('/account/security', Security::class)->name('account.security');
        Route::post('/logout', LogoutController::class)->name('logout');
        Route::post('/impersonation/exit', [ImpersonationController::class, 'exit'])->name('impersonation.exit');

        Route::livewire('/roles', RolesIndex::class)->middleware('permission:roles:view|roles:manage')->name('roles.index');
        Route::livewire('/roles/create', RolesEdit::class)->middleware('permission:roles:manage')->name('roles.create');
        Route::livewire('/roles/{role}/edit', RolesEdit::class)->middleware('permission:roles:manage')->name('roles.edit');
        Route::livewire('/learners', LearnersIndex::class)->middleware('permission:learners:view')->name('learners.index');
        Route::livewire('/learners/create', LearnersForm::class)->middleware('permission:learners:manage')->name('learners.create');
        Route::livewire('/learners/{learner}', LearnersShow::class)->middleware('permission:learners:view')->name('learners.show');
        Route::livewire('/learners/{learner}/edit', LearnersForm::class)->middleware('permission:learners:manage')->name('learners.edit');
        Route::get('/learners/{learner}/documents/{document}', LearnerDocumentController::class)->middleware('permission:learners:view')->name('learners.documents.show');
        Route::get('/learners/{learner}/photo', LearnerPhotoController::class)->middleware('permission:learners:view')->name('learners.photo');
        Route::get('/learners/{learner}/print/{kind}', LearnerDocumentPdfController::class)->middleware('permission:reports:manage')->whereIn('kind', BuildLearnerDocument::KINDS)->name('learners.document-pdf');
        Route::get('/learners/{learner}/id-card', LearnerIdCardController::class)->middleware('permission:learners:manage')->name('learners.id-card');
        Route::livewire('/admissions', AdmissionsIndex::class)->middleware('permission:admissions:manage')->name('admissions.index');
        Route::livewire('/admissions/create', AdmissionsForm::class)->middleware('permission:admissions:manage')->name('admissions.create');
        Route::livewire('/admissions/{application}', AdmissionsShow::class)->middleware('permission:admissions:manage')->name('admissions.show');
        Route::livewire('/admissions/{application}/edit', AdmissionsForm::class)->middleware('permission:admissions:manage')->name('admissions.edit');
        Route::get('/admissions/{application}/letter', AdmissionLetterController::class)->middleware('permission:admissions:manage')->name('admissions.letter');
        Route::livewire('/classes', ClassesIndex::class)->middleware('permission:classes:view|classes:manage')->name('classes.index');
        Route::livewire('/classes/rollover', ClassesRollover::class)->middleware('permission:lifecycle:manage')->name('classes.rollover');
        Route::livewire('/classes/{classGroup}', ClassesShow::class)->middleware('permission:learners:view')->name('classes.show');
        Route::get('/classes/{classGroup}/id-cards', ClassIdCardsController::class)->middleware('permission:learners:manage')->name('classes.id-cards');
        Route::livewire('/subjects', CurriculumSubjects::class)->middleware('permission:curriculum:view|curriculum:manage')->name('subjects.index');
        Route::livewire('/pathways', CurriculumPathways::class)->middleware('permission:curriculum:view|curriculum:manage')->name('pathways.index');
        Route::livewire('/allocations', CurriculumAllocations::class)->middleware('permission:allocations:manage|curriculum:view')->name('allocations.index');
        Route::livewire('/assessments', AssessmentsIndex::class)->middleware('permission:assessments:enter|assessments:manage')->name('assessments.index');
        // The offline mark grid. On the web group so it uses the session and CSRF, not a stored token.
        Route::get('/api/v1/sync/assessments/{assessment}', [AssessmentSyncController::class, 'show'])->middleware(['permission:assessments:enter|assessments:manage', 'throttle:120,1'])->name('api.v1.sync.assessments.show');
        Route::post('/api/v1/sync/assessments/{assessment}/results', [AssessmentSyncController::class, 'store'])->middleware(['permission:assessments:enter|assessments:manage', 'throttle:120,1'])->name('api.v1.sync.assessments.results');
        Route::livewire('/assessments/{assessment}/marks', AssessmentMarks::class)->middleware('permission:assessments:enter|assessments:manage')->name('assessments.marks');
        Route::livewire('/ratings', AssessmentRatings::class)->middleware('permission:assessments:enter|assessments:manage')->name('ratings.index');
        Route::livewire('/ratings/comments', AssessmentCommentBank::class)->middleware('permission:assessments:manage')->name('ratings.comments');
        Route::livewire('/national-results', AssessmentNationalResults::class)->middleware('permission:assessments:manage')->name('national-results.index');
        Route::get('/national-results/template', NationalResultsTemplateController::class)->middleware('permission:assessments:manage')->name('national-results.template');
        Route::livewire('/progress/{learner}', AssessmentProgress::class)->middleware('permission:assessments:manage')->name('progress.show');
        Route::livewire('/exams', AssessmentExams::class)->middleware('permission:assessments:manage')->name('exams.index');
        Route::livewire('/exams/{exam}', AssessmentExamSetup::class)->middleware('permission:assessments:manage')->name('exams.show');
        Route::livewire('/exams/{exam}/results', AssessmentExamResults::class)->middleware('permission:assessments:enter|assessments:manage')->name('exams.results');
        Route::get('/exams/{exam}/results.csv', ExamResultsExportController::class)->middleware('permission:assessments:enter|assessments:manage')->name('exams.results.export');
        Route::livewire('/archive', AssessmentArchive::class)->middleware('permission:assessments:manage')->name('archive.index');
        Route::get('/archive/export', ArchiveExportController::class)->middleware('permission:assessments:manage')->name('archive.export');
        Route::middleware('permission:reports:prepare|reports:sign|reports:manage')->group(function (): void {
            Route::livewire('/reports', ReportsIndex::class)->name('reports.index');
            Route::livewire('/reports/{reportRun}', ReportsShow::class)->name('reports.show');
            Route::get('/reports/card/{report}', ReportCardController::class)->name('reports.card');
        });
        Route::get('/reports/{reportRun}/zip', ReportZipController::class)->middleware('permission:reports:manage')->name('reports.zip');
        Route::livewire('/analytics', ReportsAnalytics::class)->middleware('permission:analytics:view')->name('analytics.index');
        Route::get('/analytics/{level}/{term}/export', AnalyticsExportController::class)->middleware('permission:analytics:view')->name('analytics.export');
        Route::livewire('/grading', AssessmentSchemes::class)->middleware('permission:curriculum:view|grading:manage')->name('grading.index');
        Route::livewire('/timetable', TimetableEditor::class)->middleware('permission:timetable:view|timetable:manage')->name('timetable.index');
        Route::livewire('/timetable/setup', TimetableSetup::class)->middleware('permission:timetable:manage')->name('timetable.setup');
        Route::get('/timetable/{term}/class/{classGroup}', [TimetablePrintController::class, 'classTimetable'])->middleware('permission:timetable:view|timetable:manage')->name('timetable.print.class');
        Route::get('/timetable/{term}/teacher/{membership}', [TimetablePrintController::class, 'teacher'])->middleware('permission:timetable:view|timetable:manage')->name('timetable.print.teacher');
        Route::get('/timetable/{term}/room/{room}', [TimetablePrintController::class, 'room'])->middleware('permission:timetable:view|timetable:manage')->name('timetable.print.room');
        Route::livewire('/calendar', CalendarIndex::class)->middleware('permission:calendar:view|calendar:manage')->name('calendar.index');
        Route::get('/calendar/template', CalendarTemplateController::class)->middleware('permission:calendar:manage')->name('calendar.template');
        Route::livewire('/imports', ImportsIndex::class)->middleware('permission:imports:run')->name('imports.index');
        Route::get('/imports/template/{type}', [LearnerSheetController::class, 'template'])->middleware('permission:imports:run')->whereIn('type', ['csv', 'xlsx'])->name('imports.template');
        Route::get('/imports/export/{type}', [LearnerSheetController::class, 'export'])->middleware('permission:imports:run')->whereIn('type', ['csv', 'xlsx'])->name('imports.export');
        Route::get('/imports/nemis/{type}', [LearnerSheetController::class, 'nemis'])->middleware('permission:imports:run')->whereIn('type', ['csv', 'xlsx'])->name('imports.nemis');
        Route::livewire('/imports/{batch}', ImportsShow::class)->middleware('permission:imports:run')->name('imports.show');
        Route::get('/imports/{batch}/errors', [LearnerSheetController::class, 'errors'])->middleware('permission:imports:run')->name('imports.errors');
        Route::livewire('/data-requests', PrivacyIndex::class)->middleware('permission:dsr:manage')->name('privacy.index');
        Route::livewire('/staff', StaffIndex::class)->middleware('permission:staff:view|staff:manage')->name('staff.index');
        Route::livewire('/staff/invite', StaffInvite::class)->middleware('permission:staff:manage')->name('staff.invite');
        Route::livewire('/staff/{membership}', StaffShow::class)->middleware('permission:staff:view|staff:manage')->name('staff.show');
        Route::livewire('/members', MembersIndex::class)->middleware('permission:members:view|members:manage')->name('members.index');
        Route::livewire('/onboarding', OnboardingWizard::class)->middleware('permission:school:manage')->name('onboarding');
        Route::get('/school/logo', SchoolLogoController::class)->name('school.logo');
        Route::livewire('/settings', SettingsIndex::class)->middleware('permission:settings:manage')->name('settings.index');
        Route::livewire('/audit', AuditIndex::class)->middleware('permission:audit:view')->name('audit.index');
        Route::get('/audit/export', AuditExportController::class)->middleware('permission:audit:export')->name('audit.export');
    });
});
