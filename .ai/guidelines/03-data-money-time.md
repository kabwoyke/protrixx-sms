# Data, money, time and MySQL conventions

- Primary keys: UUIDv7 or ULID via `HasUuids` or `HasUlids` (ADR-0002). Never expose auto-increment ids.
- App timezone is UTC. Display in `Africa/Nairobi` through one presenter or `Clock` helper. Calendar dates and dates of birth are `DATE`. Use `CarbonImmutable`.
- Money is BIGINT minor units (KES cents) behind a `Money` value object (`brick/money`). Never floats.
- Ledger tables are append-only: MySQL triggers reject UPDATE and DELETE, and the app only inserts. Corrections are reversing entries. Balance-changing work runs in a transaction with `lockForUpdate()` on the account row. Idempotency keys are `UNIQUE(tenant_id, idempotency_key)`.
- MySQL: InnoDB, utf8mb4, strict `sql_mode`. JSON columns for grading schemes and settings, with generated columns for anything queried. Tests run on real MySQL (local MySQL and CI), never SQLite.
- Phone numbers: normalise to E.164 (`+2547XXXXXXXX`; accept `07...`, `01...`, `2547...`) through one shared helper wrapping `propaganistas/laravel-phone`.
- Soft deletes for people and finance records. Hard delete only through the data-subject erasure tool.
- Migrations: expand/contract. No destructive migration without a documented backfill and rollback. Check table-lock impact on large tables. Review every migration for indexes, `tenant_id` and composite foreign keys. `down()` must work in dev.
- Grading scales, boundaries, fee amounts, term dates, subject lists and statutory rates are data, never constants.
