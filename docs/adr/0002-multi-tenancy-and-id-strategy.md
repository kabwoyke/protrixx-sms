# ADR-0002: Multi-tenancy without row-level security, and ID strategy

- **Status:** Accepted (Phase 0 spike, approved by the owner on 2026-12-18)
- **Phase:** 0
- **Supersedes:** none

## Context

Protrixx SMS is multi-tenant: one school is one tenant, and each school's learner, health and fee data must never reach another school (Data Protection Act 2019, children's data). MySQL has no row-level security, so isolation has to be enforced by the application in layers and proven by tests.

Options considered:

1. **In-house trait and context** (chosen).
2. **`stancl/tenancy` in single-database mode.**

## Decision

Build tenancy in-house, in `app/Support/Tenancy`, single database, `tenant_id` on every tenant-owned table.

| Piece | Behaviour |
|---|---|
| `Tenancy` | Current tenant lives in Laravel `Context` (so it appears in every log line and follows queued jobs). `id()` throws `NoTenantContext` instead of returning null. `run()` restores the previous tenant even on failure. Only well-formed ULIDs are accepted, because ids end up in cache keys and paths. `cacheKey()` and `path()` add the tenant prefix; `path()` rejects traversal. |
| `BelongsToTenant` | Global `TenantScope` (`tenant_id = current`), fills `tenant_id` on create, throws `CrossTenantAccess` if a row is created for another tenant or `tenant_id` is changed. |
| `TenantAware` + `RestoreTenantContext` | Jobs capture the tenant when dispatched; the worker restores it, and the job fails if the tenant id is missing or the tenant is gone. |
| Migration lint | Reads the real schema after migrating: every table not on the global allowlist needs `tenant_id` NOT NULL, a tenant-leading index and a foreign key to `tenants`. The allowlist needs a reason per entry and rejects stale or contradictory entries. |
| Code rules | Every model whose table has `tenant_id` must use the trait, and only those. Application code (outside `app/Support/Tenancy`) may not call `withoutGlobalScopes()`, `DB::table/raw/select/statement/...` or the `*Raw` query methods; the allowlist of reviewed exceptions is empty. Pest architecture tests keep the domain layer free of web-layer dependencies. |
| Isolation harness | One sample table (`tenancy_probes`), exercised through models, mass updates and deletes, jobs, an HTTP route and a Livewire component (including a locked-property attack and a component state replayed under another tenant). |

**IDs:** ULID (`HasUlids`, `foreignUlid`) for all tables. Sortable, non-guessable, no auto-increment ids exposed. The `tenants` table is the one global table.

## Why not `stancl/tenancy`

Facts checked on 2026-12-18:

- `stancl/tenancy` v3.10.1 resolves with Laravel 13 and PHP 8.4 (`composer require --dry-run`), and is MIT licensed.
- It was **not** installed or trialled. The points below come from its documented design, not from testing here.

Reasoning:

- It is built around tenant identification, bootstrappers and optional per-tenant databases. We want one database for now, so most of that machinery would sit unused.
- Our non-negotiable rules (fail closed with no tenant, lint on the real schema, ban on raw SQL, locked tenant id in Livewire, job fail-closed) would need the same custom tests on top of it.
- The in-house layer is small enough to read in one sitting, which matters for a safety-critical control.

**Escape hatch kept:** application code outside the tenancy layer does not assume a single database. If a very large school group later needs its own database, adopt `stancl/tenancy` (or extend `Tenancy`) at that point; the `Tenancy::run()` boundary is the seam.

## Consequences and known gaps (tracked for Phase 1 unless noted)

1. **Tenant resolution for HTTP is not built.** Phase 1 adds the resolver (subdomain or token). It must run *before* implicit route-model binding, or bound models will be looked up with no tenant and throw. Add a test that proves the ordering.
2. **Listeners, notifications and Artisan commands** need the same restore-and-fail-closed treatment as jobs (a `TenantAware` equivalent for each). Jobs are done.
3. **Composite foreign keys** `(tenant_id, id)` between tenant tables: the harness table has the `(tenant_id, id)` unique key that makes them possible; the first real child tables must use them.
4. **Super-admin and impersonation** need an explicit, audited way to act across tenants. None exists yet by design: there is no `withoutTenant()`.
5. **No custom PHPStan rule.** The source-scan test covers the banned calls today. A PHPStan rule would give earlier feedback in editors; add if the scan proves too coarse.
6. **Harness removal (done in Phase 1):** `TenancyProbe`, its migration, factory, `CountProbes` job and `TenancyProbes` component are gone. The generic isolation suite (`tests/Feature/Tenancy/IsolationSuiteTest.php`) discovers every tenant-owned model, table and route instead, and a test-only job (`tests/Fixtures/TenantJobProbe.php`) keeps the tenant-aware-job pattern covered.
7. **Context carries the tenant into every queued job**, including jobs that do not use `TenantAware`. That is safe (more context, never less) but means `TenantAware` is the explicit contract, not the only mechanism.
8. **Shared dev server finding:** the lint originally scanned every database on the shared MySQL server. It is now restricted to this project's database. Use a dedicated MySQL user limited to this project's databases (open item for the owner).

## Verification

`composer verify` runs: the isolation suite (`tests/Feature/Tenancy`, 33 tests), the migration lint and its rule tests, the model and source-scan tests, and the architecture suite (`tests/Arch`). The source scan was checked against a deliberate violation and fails as intended.
