# Phase 1 — Platform core (≈2–3 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: tenancy-testing, data-protection-kenya.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [x] Tenancy: Organization → School (tenant) → Campus; subdomain/token tenant resolution middleware; `BelongsToTenant` and `TenantAware` rolled out; migration-lint and arch tests enforced in CI
- [x] Auth: email or phone + password (argon2id), Sanctum (SPA cookie for web, personal access tokens for mobile/API), device sessions, password reset, phone OTP (fake SMS driver), throttling and lockout, optional TOTP for admin roles
- [x] RBAC: `spatie/laravel-permission` with teams (team = school); permission catalogue; default Kenyan school roles (PLAN §3); per-school role customisation; Policies; permissions shared to the front end for UI gating
- [x] Append-only audit log (actor, action, entity, before/after, ip, request id) with viewer UI; MySQL triggers block updates and deletes
- [x] School onboarding wizard: profile (public/private, day/boarding/mixed, levels offered, county/sub-county, UIC/KNEC/NEMIS fields), branding (logo, accent colour with contrast auto-darken, letterhead), academic years and terms
- [x] Settings framework: typed per-tenant settings (JSON) with defaults, validation and caching
- [x] Protrixx super-admin console on the central domain with a separate guard (Filament if adopted in ADR-0001, themed with the brand colour): tenant CRUD, suspend/reactivate, feature flags per tenant, audited impersonation with a visible banner
- [x] Staff app shell: role-based navigation and dashboards (placeholders) using the Protrixx brand tokens
- [x] Dev tooling for AI and humans: `Tenancy::run($tenantId, fn)` helper, `php artisan tenant:tinker {tenant}`, and seeded demo tenants (`demo-primary`, `demo-secondary`) with stable ids, fake Kenyan-style data and fake phone numbers

**Gate:** the isolation suite covers **every** table and route; auth and RBAC ≥ 90% coverage; manual pen-test checklist for auth completed; impersonation fully audited.
