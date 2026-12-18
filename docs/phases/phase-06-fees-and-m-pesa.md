# Phase 6 — Fees and M-Pesa (≈4 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: fees-and-ledger, mpesa-daraja, tenancy-testing.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [ ] Fee structures by vote head, level, boarding/day, new/continuing, term; optional items; discounts, bursaries, scholarships, waivers, sibling discounts
- [ ] Invoicing (term, ad hoc), credit/debit notes, opening balances for migration, arrears carry-forward, overpayment credit
- [ ] Append-only ledger (double-entry style; MySQL triggers block updates/deletes; `lockForUpdate()` on account rows), receipts (PDF + SMS), cash/cheque/bank/M-Pesa, allocation rules (oldest-first, vote-head priority)
- [ ] Daraja integration: per-school encrypted credentials, C2B URL registration + validation/confirmation, STK Push + query, idempotent authenticated callbacks, raw payload storage
- [ ] Suspense queue for unmatched payments with matching suggestions; daily reconciliation job
- [ ] Fake Daraja simulator for tests and demos
- [ ] Reports: fee statements, arrears, collection dashboard, daily cash-up, vote-head income
- [ ] Expenses and budget-lite per vote head; capitation/NG-CDF/bursary income recording
- [ ] Bank statement CSV import and matching (stretch)

**Gate:** replay of 10,000 simulated callbacks (duplicates, out-of-order, late) reconciles with zero drift; ledger invariants (debits = credits, no negative balances from bugs) hold under property tests; a human completes a Daraja sandbox end-to-end payment; production go-live checklist written.
