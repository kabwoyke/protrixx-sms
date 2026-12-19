---
name: auth-rbac-audit
description: How sign-in, roles and abilities, the audit log, settings and feature flags, and support (impersonation) sessions work in Protrixx SMS. Use when adding a permission, a role, an audited action, a setting, a feature flag, a school screen, or anything a support session must not be able to do.
---

# Auth, RBAC and audit: how to add things

Read ADR-0009 (identity, RBAC, impersonation) and ADR-0010 (audit log) for the reasoning. This is the checklist.

## A new ability (permission)

1. Add a constant to `App\Domain\Access\PermissionCatalogue` and list it in a group in `groups()` (`all()` is built from the groups). `PermissionCatalogue::sync()` creates the missing ability rows.
2. Decide which default role templates hold it in `App\Domain\Access\RoleTemplates` (the Principal holds everything).
3. Add `ui.abilities` entry keyed by the ability string (for example `'members:view' => ['label' => ..., 'help' => ...]`) in `lang/en/ui.php` and `lang/sw/ui.php`. The language-parity test fails otherwise.
4. Protect the route with `permission:<ability>` middleware AND authorize in the Livewire `mount` and every public action (Policy or `can`).
5. **Existing schools do not get it automatically.** `ProvisionSchoolRoles` is idempotent but only creates roles that are missing; it never changes a role that exists, because schools may have edited theirs. To give an existing template role a new ability, write a deliberate migration or command that attaches it, and audit it. New schools get the current templates.

## A new school screen or route

- Routes go in `routes/tenant.php` (school host) with `permission:` middleware, or on the allowlists in `PublicRoutesTest` with a reason.
- The discovering isolation suite (`tests/Feature/Tenancy/IsolationSuiteTest.php`) then covers it automatically: another school's member gets 403, a guest is sent to sign in, a person without the ability is refused. If it needs a route parameter the suite does not know, it fails and tells you to teach `isolationCall()`.
- If it should appear in the menu, add it to `App\Support\Navigation\StaffNavigation` with the ability that gates it. The test that opens every menu link as every role will catch a link that is shown but refused.

## A new tenant table or model

- Follow the tenancy-testing skill. The isolation suite builds one row per `BelongsToTenant` model from its factory, so the model needs a factory (or an entry in `isolationBuilders()`).

## Audit

- Call `RecordAudit::handle(action, entity, before, after)` from the Action, not from the controller. Or put the `Audited` trait on a model for create, update and delete.
- Never put raw personal data, tokens or secrets in `before` or `after`. Redaction masks common keys, but it is a safety net, not a licence.
- The table is append-only (MySQL triggers). Fix mistakes with a new row.
- Actor and impersonator come from `AuditActor` and request context; do not pass them by hand in web code.

## Support (impersonation) sessions

- A support session acts as a real school user. Anything a support person must never do (change a password, devices, two-step verification, roles, who has access, email or phone) must start with `SupportSession::forbid()` **in the Action**, not in the UI, and have a test that sets `Context::add('impersonator_id', ...)` and expects a 403.

## Escalation and lock-out

- Anything that assigns roles or abilities goes through `EnsureActorHoldsAbilities` (you cannot give what you do not hold) and `EnsureRolesStayManageable` (a school cannot lose its last role manager). Pass the signed-in user as `$actor`; seeders and system code pass none.

## Settings and feature flags

- A setting is a `SettingDefinition` in `SettingCatalogue` (type, default, rules). Read through `TenantSettings`, write through `SetTenantSetting` (audited, cache cleared). Never read the table directly.
- A feature flag is a constant in `Features`; check with `Features::enabled()`. Flags are set from the console and audited.

## Never

- Add a route without a permission or an allowlist entry.
- Trust a Livewire public property for an id or a permission: `#[Locked]` it and re-fetch through a tenant-scoped query.
- Log phone numbers, emails, codes, tokens or passwords.
