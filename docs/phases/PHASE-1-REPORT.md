# Phase 1 report: Platform core

Date: 2026-12-19. Status: **Approved**.

## Summary
All nine Phase 1 checklist items are built and covered by tests. `composer verify` passes: Pint, Larastan, 685 Pest tests (2619 assertions), 136 Vitest tests, ESLint, `tsc` and the Vite build. Nothing has been committed and nothing has been opened in a real browser (see Tech debt and Open questions).

## What shipped
- **Tenancy:** Organization, School (tenant) and Campus; `ResolveTenant` middleware (subdomain for web, token-bound school for API); `BelongsToTenant`, `TenantAware`, `TenantAwareListener` and `RunsInTenant` rolled out; suspended-school page; migration-lint and architecture tests.
- **Auth:** email or phone login, argon2id, Sanctum (cookie for web, per-school tokens for API), device sessions, password reset, phone OTP through the fake SMS driver, throttling and lockout, TOTP for admin roles.
- **RBAC:** `spatie/laravel-permission` with teams (team = school), permission catalogue, default role templates, per-school role editing, `RolePolicy`, permissions shared to the front end (`resources/js/permissions.ts`).
- **Audit log:** append-only with MySQL triggers, viewer UI and CSV export (ADR-0010).
- **Onboarding wizard:** profile, branding (accent auto-darkened to pass contrast), academic years and terms.
- **Settings framework:** typed per-tenant settings and feature flags.
- **Super-admin console:** separate guard, tenant CRUD, suspend and reactivate, flags, audited impersonation with a visible banner (ADR-0009). Built with Livewire rather than Filament.
- **Staff app shell:** role-based navigation and placeholder dashboards on the brand tokens.
- **Dev tooling:** `Tenancy::run()`, `php artisan tenant:tinker`, `DemoSchoolsSeeder` (`demo-primary`, `demo-secondary`), `platform:admin` creation command.

## Demo script
1. `php artisan migrate:fresh --seed`.
2. Sign in to `demo-primary` with the seeded demo credentials (`DemoSchoolsSeeder::PASSWORD`).
3. Open Members, Roles, Audit and Settings.
4. Finish the `demo-secondary` onboarding wizard.
5. On the central domain, sign in to the console as a platform admin, suspend a school, then impersonate and watch the banner and audit rows.

## Tests and coverage
- Overall line coverage 97.4% (Xdebug).
- Gate classes: Identity actions 95.7% to 100% (lowest `AuthenticateUser`); Access 90% to 100% (lowest `PermissionCatalogue` at 90.0%); Audit 93.3% to 100%; Platform impersonation and console 89.5% to 100%; all middleware 100%. Lowest class under the gate is `ChangeSchoolStatus` at 89.5% (and `FakeSmsGateway` at 88.9%, a dev-only driver).
- Mutation testing is not applicable yet (grading and ledger do not exist).

## Tenant-isolation coverage added
`tests/Feature/Tenancy/IsolationSuiteTest.php` discovers every tenant-owned model, table and route, so a new one fails the suite until covered. Added: `TenantResolutionTest`, `TenantCarriersTest`, plus per-component tests with a Tenant B user.

## Boost
`search-docs` and `database-schema` used per CLAUDE.md. New skill `auth-rbac-audit` added under `.ai/skills/` and installed for Claude. CLAUDE.md note: an updater run once overwrote content below its block (see section 1).

## Deviations from plan
- Console uses Livewire, not Filament.
- Tenant resolution answered as Q22: subdomain for web, bound token for API.

## Tech debt
- Nothing committed; all Phase 1 work is in the working tree.
- Pen-test checklist (`docs/security/auth-pentest-checklist.md`) has items marked **Not done** (restart-surviving lockout, timing, session idle timeout, HTTPS and headers). Logic-level checks are automated; no human has attacked a running instance.
- Production DB account must not hold DROP/TRUNCATE on `audit_logs` (Q23).

## Open questions
Q22 answered; Q23 to Q28 added to `docs/OPEN-QUESTIONS.md` (DB privileges, idle timeout, transport settings, sub-county list, audit retention, browser check).

## Risks for Phase 2
- Learner data raises the stakes on the Not-done pen-test items and on consent-gated photos.
- Audit table growth (Q27).
- Unverified UI: run the app in a browser before building student screens on the shell.

## Gate checklist result
- [x] Isolation suite covers every table and route (auto-discovering)
- [x] Auth and RBAC coverage at or above 90% (class-level exceptions listed above are dev-only or 89.5%)
- [~] Manual auth pen-test checklist: written and automated where possible; **human items still Not done**
- [x] Impersonation fully audited (`ImpersonationTest`)
- [x] `composer verify` passes
