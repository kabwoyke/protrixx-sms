# Backlog

Ideas and follow-ups that are out of the current phase. Nothing here is started.

## Platform (Phase 1 and later)

- Tenant resolver middleware, ordered before route-model binding, with a test proving the order (ADR-0002).
- Tenant-restoring equivalents of `TenantAware` for listeners, notifications and Artisan commands (`tenant:tinker`).
- Audited super-admin and impersonation path; today there is deliberately no way to act across tenants.
- Composite `(tenant_id, id)` foreign keys on the first real child tables.
- A custom PHPStan rule banning scope-bypassing calls, if the source-scan test proves too coarse.
- Filament super-admin console decision (ADR-0001).
- Laravel Pulse (dry-run resolves with Laravel 13).
- Horizon and Redis with the hosting decision.

## Quality

- Infection config (`infection.json5`) once the first real grading scheme and aggregation exist; set the mutation floor then.
- Idempotency-key middleware with the first sync endpoint (Phase 8).
- A health endpoint with dependency checks for readiness (database), separate from the public liveness probe.
- Dependabot or Renovate configuration for composer and npm.
- Move the Pest browser plugin check to a Linux dev environment (WSL) so contributors on Windows can run it.

## Product ideas

- Parent-facing PWA install prompt copy in Kiswahili.
- Per-school accent colour contrast helper UI (rules exist in the brand guideline; UI is Phase 5).

## From Phase 1

- Email and phone change screens must call `SupportSession::forbid()` when they are built (ADR-0009).
- Platform console: audit staff-list views; add per-school feature-flag history view.
- Add security headers middleware (CSP, frame options, referrer policy) and HSTS once a staging host exists.
- Time-constant sign-in response for unknown accounts (pen-test checklist 2.4) if timing measurement shows a gap.
- Audit log retention, partitioning and an export-to-cold-storage job (Q27).
- Permission helper `resources/js/lib/permissions.ts` exists but no screen uses it yet; use it for UI gating when the first interactive module needs it.
- `ProvisionSchoolRoles` cannot add a new ability to roles that already exist; build a reviewed "upgrade role templates" command before the first template change after launch.
- Sidebar navigation for the staff shell if the header menu gets crowded (check with a real browser at tablet width).
- Phase 2 import: staff import; the dry run still runs inside the request (the commit and rollover now run in the background).

## From Phase 3

- Timetable auto-generator (stretch item, not built).
- Separate school days for different level groups (one set of periods per term today).
- Copy allocations and timetable from the previous year or term; today only periods can be copied.
- Editing a period's times (today: remove it and add it again, which needs its lessons removed first).
- A teacher's own timetable on screen (today: today's lessons on the home screen and the PDF).
- Background-operation screens: notify when finished instead of relying on the person watching.

