# Backlog

Ideas and follow-ups that are out of the current phase. Nothing here is started.

## Platform (Phase 1 and later)

- Tenant resolver middleware, ordered before route-model binding, with a test proving the order (ADR-0002).
- Tenant-restoring equivalents of `TenantAware` for listeners, notifications and Artisan commands (`tenant:tinker`).
- Audited super-admin and impersonation path; today there is deliberately no way to act across tenants.
- Remove the Phase 0 harness: `TenancyProbe`, its migration and factory, `CountProbes`, `TenancyProbes` component.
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
