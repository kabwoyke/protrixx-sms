# Phase 2 report: Student information system

Date: 2026-12-20. Status: approved by the owner on 2026-12-20.

## Summary
The people layer is built: learners, guardians, classes, admissions, lifecycle and rollover, staff records, bulk import and export, consent, data-subject requests, search, ID cards and photos.

## What shipped
All ten checklist items. Added in the last session: search with filters and saved views, ID cards (single card and class sheet of eight per A4 page), the data requests screen, the end-of-year rollover, a full demo school and the `learner-records` skill.

## Demo script
1. `php artisan migrate:fresh --seed`, then `php artisan db:seed --class=DemoLearnersSeeder` (2,000 learners in `demo-secondary`).
2. Sign in as `principal2@gmail.com` (password `123456`).
3. Learners: search "Atieno", filter by level, save the view.
4. Open a learner: record photo consent, upload a photo, print the ID card, withdraw consent and see the photo go.
5. Data requests: log a copy-of-data request and download it; log a restriction; log an erasure and type the admission number.
6. Classes, then End of year rollover: create missing classes, mark one repeater, run.

Printing PDFs needs `LARAVEL_PDF_CHROME_PATH` in `.env` if Chrome is not auto-detected (Q29).

## Tests and coverage
- `composer verify`: see the gate table. Coverage was not measured this phase.
- Import of 2,000 learners is asserted under 60 s. Rollover of the 2,000-learner demo school took 36 to 48 s on the development machine.

## Tenant isolation coverage added
New tenant tables are picked up by the isolation suite (learners and related, classes, admissions, staff, imports, consents, saved views, data requests), as are the new routes. PDF rendering is faked in the suite.

## Boost
The `laravel-boost` MCP server failed to connect in the last session, so APIs were checked against Artisan and the installed package source. Added skill `.ai/skills/learner-records`.

## Deviations from plan
- Search: several words must all match (so "Jane Otieno" does not list every Jane). FULLTEXT adds any-order and middle-name matching.
- Data requests are open to roles holding `dsr:manage`, which by default is the Principal only.
- One raw SQL statement outside `app/Support/Tenancy`: `EraseLearner` sets the variable that lets erasure past the append-only history trigger. It is listed in `TenantCodeRulesTest` and **needs your sign-off**.
- Restriction stops consent-based uses, register export and ID cards. It does not stop class lists, lifecycle or rollover.

## Fixed along the way
- A search for `%` listed every learner.
- Guardian names and special needs were written unmasked to the append-only audit trail. Rows written before the fix keep them; this only affects development databases.

## Tech debt
- Rollover and imports run inside the web request (36 to 48 s for 2,000). A web server with a 30 s limit would cut them off: queue them before real schools use them.
- Erasure does not clear a learner's name from someone's saved search, and there is no tool to erase an applicant who was never admitted.
- Nothing from Phase 2 has been used in a real browser (Q28 still applies).
- Staff bulk import is not built (backlog).

## Open questions
Q29 to Q31 and Q33, and new Q34 (retention before erasure) and Q35 (what restriction must stop) in `docs/OPEN-QUESTIONS.md`.

## Risks for Phase 3
Academic structure hangs subjects off the levels and classes made here. Staff subjects are free-form lists today and will need linking to real subjects.

## Gate checklist
| Gate item | Result |
|---|---|
| Import 2,000 learners under 60 s with a clean error report | Pass (test) |
| Rollover tested on a full demo school | Pass (test, 36 to 48 s) |
| Consent gating tested | Pass (photo, ID card, restriction) |
| Tenant isolation and permission tests | Pass |
| `composer verify` | Pass |
