---
name: tenancy-testing
description: Checklist for adding any table, model, route, job, Livewire component or API endpoint without breaking tenant isolation. Use whenever you create or change tenant-owned data or code that touches it.
---

# Tenancy checklist

MySQL has no row-level security, so isolation depends on these steps. Do all that apply.

## New table or migration

1. Add `tenant_id` (NOT NULL) and make every tenant-scoped unique key or index lead with it.
2. Use composite foreign keys `(tenant_id, id)` for references to other tenant tables where practical.
3. If the table is truly global (a catalogue), add it to the explicit allowlist in the migration-lint test with a one-line reason.
4. Run the migration-lint test.

## New model

1. Use `BelongsToTenant` (global scope and auto-assign `tenant_id`).
2. Add a factory that creates the model for a given tenant.
3. Confirm the Pest architecture test passes (it fails if a tenant model lacks the trait).

## New route, controller, API endpoint or Livewire component

1. Add permission middleware or Policy checks; authorize in every Livewire action as well as `mount`.
2. Add it to the cross-tenant test: act as Tenant B and request Tenant A ids; expect not found or forbidden and no Tenant A data in the response.
3. For Livewire, use `Livewire::test()` with a Tenant B user and Tenant A ids.

## New job, listener, notification, scheduled or Artisan command

1. Use `TenantAware`; pass the tenant id, not model instances from another context.
2. Test that the job restores tenant context and that it fails closed if the tenant is missing.

## Cache, files, search, queues

- Prefix keys, paths and index names with the tenant id.

## Exploring in tinker or with database-query

- These bypass nothing by themselves, but raw queries ignore global scopes. Use `Tenancy::run($tenantId, fn () => ...)` or `php artisan tenant:tinker {tenant}` and work only on the seeded demo tenants.

## Never

- `withoutGlobalScopes()`, `DB::table()`, `DB::raw()` or raw SQL on tenant tables outside `app/Support/Tenancy` and reviewed repositories.
