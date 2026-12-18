---
name: fees-and-ledger
description: Fees, invoicing and the append-only ledger. Use when building fee structures, vote heads, invoices, payments, allocations, arrears, waivers or bursaries, receipts, or any code that changes a balance.
---

# Fees and ledger

## Fee structure

- Built from vote heads (tuition, boarding, activity, medical, RMI and so on) by level, boarding or day, new or continuing learner, and term. Optional items (uniform, trips, lunch) are separate lines.
- Public schools also record capitation, bursary and NG-CDF income. Bursaries, scholarships, waivers and sibling discounts are first-class.
- Amounts are data entered by the school. Never hardcode a fee.

## Ledger rules

- Money is BIGINT minor units (KES cents) in a `Money` value object. Never floats.
- Double-entry style, append-only. MySQL triggers reject UPDATE and DELETE on ledger tables. Corrections are reversing entries.
- Every balance-changing operation runs in one DB transaction with `lockForUpdate()` on the account row, and carries an idempotency key: `UNIQUE(tenant_id, idempotency_key)`.
- Invariants to test with property-style tests: debits equal credits; allocations never exceed the payment; replaying the same payment twice changes nothing.

## Flows

- Invoices: term and ad hoc, credit and debit notes, opening balances for migration, arrears carry forward, overpayment becomes credit.
- Allocation: oldest-first by default, optional vote-head priority per school.
- Receipts: PDF and SMS. Statements, arrears reports, collection dashboard, daily cash-up.
- Expenses and budget-lite per vote head.
- Fee-clearance gating of reports is a school setting, default off.

Payments arrive through the mpesa-daraja skill's flows (and cash, cheque, bank entries). Unmatched payments go to the suspense queue; they never auto-allocate on a guess.
