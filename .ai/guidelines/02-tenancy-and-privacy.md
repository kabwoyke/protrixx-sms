# Tenancy and children's data (non-negotiable)

MySQL has no row-level security, so the application enforces tenant isolation in layers.

- Every tenant-owned table has `tenant_id NOT NULL`. Every tenant-scoped unique key or index leads with `tenant_id`, for example `UNIQUE(tenant_id, admission_no)`.
- Every tenant-owned Eloquent model uses the `BelongsToTenant` trait (global scope plus automatic `tenant_id` on create).
- `withoutGlobalScopes()`, `DB::table()`, `DB::raw()` and raw SQL on tenant tables are forbidden outside `app/Support/Tenancy` and reviewed repositories. Architecture tests and a PHPStan rule fail the build otherwise.
- Use composite foreign keys `(tenant_id, id)` where practical.
- Jobs, listeners, notifications, scheduled commands and Artisan commands carry the tenant id and restore context with the `TenantAware` trait.
- Cache keys, file paths, queue payloads and search indexes are tenant-prefixed.
- A new table, model, route or Livewire component is not done until it is covered by the tenant-isolation suite (see the tenancy-testing skill).
- Super-admin and impersonation actions are always audit-logged.

Children's data (Kenya Data Protection Act 2019): schools are data controllers, Protrixx is the processor.

- Learner photos are consent-gated. No valid, unwithdrawn consent means no display, export or sending. Default is no consent.
- Health, discipline and counselling data need separate permissions, encryption and access logging.
- Parents see only their own children; learners see only themselves. Test every portal endpoint for IDOR.
- Never log PII, tokens, phone numbers, M-Pesa personal fields or learner data. Redaction is central and tested.
- Never put real learner data in a development database. Seed data uses fake Kenyan-style names and `+2547000000xx` numbers only.
