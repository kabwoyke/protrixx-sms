# ADR-0004: Payments model

- **Status:** DRAFT. Pending founder decision (PLAN section 11, item 1) and the no-paid-services review of the provider (OPEN-QUESTIONS).
- **Date:** 2026-12-18

## Context

Schools collect fees through M-Pesa. The main design question is whose money flows through whose account.

## Proposed decision

1. **School-owned paybill or till.** Money settles directly to the school. Protrixx never holds school funds, which avoids regulatory and liability burden. The alternative (an aggregator account operated by Protrixx) is rejected unless the founders decide otherwise.
2. **Each school's Daraja credentials** are stored encrypted per tenant; secrets never in `.env` or logs.
3. **Ledger:** append-only, double-entry style, money as BIGINT minor units (`brick/money`), MySQL triggers rejecting UPDATE and DELETE, corrections as reversing entries, `lockForUpdate()` on the account row inside a transaction, idempotency keys `UNIQUE(tenant_id, idempotency_key)`.
4. **Callbacks** (C2B confirmation, STK result) are authenticated, idempotent and stored raw. Unmatched payments go to a **suspense queue** for the bursar; nothing is auto-assigned on a fuzzy match without human confirmation.
5. **Daily reconciliation** against Daraja transaction status.
6. **Daraja client:** a small in-house client on Laravel's HTTP client behind an interface, so tests use `Http::fake()` and dev never calls live M-Pesa.

## Open points

- Daraja itself is free to call, but go-live is per shortcode and may involve fees or paperwork on the school's side. The owner's no-paid-services rule needs an explicit decision on how that is treated (OPEN-QUESTIONS Q3).
- Daraja go-live lead time per school should be started during sales, not at install (PLAN risk table).

Nothing is built in Phase 0. This ADR is finalised before Phase 6.
