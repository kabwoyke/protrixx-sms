# ADR-0010: Append-only audit log

- **Status:** Accepted at the Phase 1 gate (pending the owner's `Approve Phase 1`).
- **Date:** 2026-12-18

## Context

Schools are data controllers; they and the Data Protection Commissioner may ask who did what to a child's record. Protrixx staff can impersonate school users, so their actions must be provably recorded. An audit trail that application code can edit is not evidence.

## Decision

- Table `audit_logs` (ULID): `tenant_id` (nullable: null means a platform-level action), actor (type, id), impersonator (platform admin id, nullable), `action`, entity (type, id), `before` and `after` JSON, `ip`, `request_id`, `created_at`. No `updated_at`: rows never change.
- **MySQL triggers** reject every UPDATE and DELETE, so the guarantee holds even for buggy code or a direct SQL session. The app only inserts. Corrections are new rows.
- `before` and `after` pass through the central redaction before storage (phones, emails, tokens, secrets, personal fields) so the audit log does not become a PII store. They record which fields changed and non-sensitive values.
- Written by an explicit `RecordAudit` action and an `Audited` model trait (create, update, delete). Authentication events (login, failure, lockout, logout, OTP, 2FA) and every platform-console action are audited.
- A school administrator sees only their own school's rows (tenant scope); platform staff see all, and viewing is itself permission-gated. Export is CSV and is also audited.
- `tenant_id` is nullable here, which the migration lint normally forbids. `audit_logs` is on the lint's reasoned exception list, with its own test that a tenant index and foreign key exist.

## Known gaps
- **MySQL triggers do not fire on `TRUNCATE TABLE` or `DROP TABLE`.** The production application database account must not hold `DROP` or privileges that allow truncating `audit_logs`; use a separate migration account. Tracked in OPEN-QUESTIONS.
- **Failed-sign-in rows can grow without bound** under a password-guessing attack, and rows can never be deleted. A retention and partitioning plan is needed before launch (BACKLOG).
- Staff-list views in the console are not themselves audited; impersonation, school changes and sign-ins are.

## Consequences
- A row cannot be removed to honour an erasure request; the data-subject erasure tool (Phase 11) must redact the personal fields at write time instead. Keeping personal data out of the log in the first place is therefore a hard requirement.
- Triggers need the `TRIGGER` privilege and compatible binary-log settings on the hosting database (ADR-0006).
