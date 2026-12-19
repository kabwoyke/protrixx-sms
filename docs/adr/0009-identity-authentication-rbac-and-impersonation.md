# ADR-0009: Identity, authentication, RBAC and impersonation

- **Status:** Accepted at the Phase 1 gate (pending the owner's `Approve Phase 1`). Where the build differs from the first draft, the text below says what was actually built.
- **Date:** 2026-12-18

## Context

Schools hold children's data. Staff, parents and learners sign in from weak networks and shared devices; some people belong to more than one school. Protrixx staff need to support schools without ever becoming an unaudited back door.

## Decisions

### Identity: global users, school membership
- `users` is global (ULID). A person has one account and joins schools through a tenant-owned membership row.
- Sign in by **email or phone** (E.164 through the shared phone helper) plus password, hashed with **argon2id**.
- Protrixx staff are **not** `users`: they live in a separate `platform_admins` table behind a separate `platform` guard and session cookie, on the central domain only. A school user can never become a platform admin by any role assignment.

### Tenant resolution
- Web: subdomain `{slug}.{central domain}`. The `ResolveTenant` middleware runs **before** route-model binding (`prependToPriorityList` before `SubstituteBindings`), because binding runs scoped queries that fail closed with no tenant. A test proves the order.
- API: a Sanctum token bound to one school (`tenant_id` on the token). The token's school must match an active membership on every request.
- Unknown host: 404. Suspended school: a clear 403 page. Central domain serves only the marketing page and the platform console.

### Sessions, lockout and OTP
- Throttling per identifier (5 failures) and per IP (25) inside a 15-minute window; a locked identifier stays locked for the rest of the window, even for the right password. The lock is a fixed window, not a growing one. Error messages never reveal whether an account exists, and a non-member counts as a failure so membership cannot be probed.
- Device sessions are listed and revocable by their owner.
- OTP codes are 6 digits, stored hashed, expire in minutes, and are attempt-limited. Delivery goes through an `SmsGateway` interface; only a fake driver exists (it never sends). The production binding throws until a provider is chosen under the no-paid-services rule.
- TOTP (RFC 6238, free `pragmarx/google2fa`) with an encrypted secret and encrypted recovery codes (they are single-use, not hashed, so they can be shown once at enrolment); a used code cannot be replayed. **Mandatory for platform admins**, and a per-school setting can require it of administrators.

### RBAC
- `spatie/laravel-permission` with teams: team = school. The team id comes from a custom resolver that reads `Tenancy`, so it cannot be forgotten or set to another school.
- Permissions are `resource:action` strings from one catalogue class. Default Kenyan role templates (PLAN section 3) are data, cloned into each school when it is created; each school may edit its own copy. Role and permission changes are audited.
- **No privilege escalation:** nobody can give a role or a member an ability they do not hold themselves (`EnsureActorHoldsAbilities`). The last person able to manage roles cannot lose that ability (`EnsureRolesStayManageable`). Both were found as gaps while writing the pen-test checklist and are covered by tests.
- Server-side policies are authoritative. Permissions are shared to the front end only to hide UI.

### Impersonation (security-critical)
- Platform admins only, with a written reason, time-limited (default 30 minutes), ended by the admin or by expiry.
- A banner is rendered on every page while active.
- Every audit row written during impersonation names both the impersonated user (actor) and the platform admin (impersonator).
- While impersonating, enforced in the actions themselves (`SupportSession::forbid()`) and tested: cannot change a password, devices or two-step verification, and cannot create, change or delete roles, assign roles or suspend and reactivate members. The support session is not subject to a school's "require two-step for administrators" rule.
- Email and phone change do not exist yet; when they are built they must call `SupportSession::forbid()` too (BACKLOG).
- Platform admins cannot be impersonated because they are a separate table and never school members. The link is single use, stored as a hash and bound to one school; it ends on time limit, exit, sign-out, or the school being suspended.
- Forbidden actions are enforced and tested at action level. Nothing has been exercised through a real browser.

## Alternatives rejected
- **Filament for the console:** support for Laravel 13 and Livewire 4 could not be confirmed, so the console is in-house Livewire (see ADR-0001).
- **One user row per school:** would force a person who works at two schools to keep two passwords.

## Consequences
- Two guards and two cookie scopes keep school and platform sessions apart.
- Moving to a provider for SMS OTP is a one-class change plus an ADR (see OPEN-QUESTIONS Q3).
