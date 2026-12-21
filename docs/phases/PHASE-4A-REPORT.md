# Phase 4A report: assessment engine (CBC)

Date: 2026-12-20. Status: **approved** on 2026-12-21, with the KJSEA sample-sheet check still open.

## Summary

Teachers can set up CBC assessments, enter marks or levels (including on a page that has lost its connection), submit them, rate competencies and values, comment on learners and record KPSEA and KJSEA results. Levels come from versioned grading data and are recalculated by the server.

**The grading values are not verified.** No KNEC circular, official rating list or sample KJSEA sheet has been supplied, so the gate's human validation is open and nothing here should reach a real report yet.

## What shipped

All eight checklist items are ticked.

- `grading-spec/`: schema with aggregation, weighting and estimate inputs; templates `cbc-4-level` (stub) and `cbc-8-level-kjsea` (draft); golden fixtures.
- PHP and TypeScript evaluators sharing those fixtures.
- School schemes: clone a template, tune, publish. A published version cannot be changed (code and database triggers).
- Assessments: formative, opener, mid-term, end-term, project, practical, portfolio, pinned to a scheme version.
- Mark grid: Alpine and Dexie island, sync API with idempotency keys, conflict flags, draft, submit, lock, unlock with reason.
- Termly ratings and class-teacher comments, with a school comment bank (en/sw).
- KPSEA and KJSEA records (manual and CSV with a check step), progress by year and a weighted estimate.

## Demo script

`php artisan migrate:fresh --seed` (wipes local data). Every demo account's password is `123456`; the school is `demo-primary.localhost`.

1. `director-of-studies@gmail.com`: **Grading** shows the demo scheme. **Assessments** shows the demo opener (submitted) and mid-term (draft).
2. `class-teacher@gmail.com` or `subject-teacher@gmail.com`: open **Enter marks** on an assessment of their own subject. Turn the network off, type marks or paste a column, turn it on again.
3. `class-teacher@gmail.com`: **Assessments → Ratings and comments**; rate a learner and add a sentence from the bank.
4. `director-of-studies@gmail.com`: **Assessments → KPSEA and KJSEA results**; open **Progress** for `DEMO-001`.

## Tests and coverage

- `composer verify`: 1,049 PHP tests and 278 Vitest tests pass.
- Grading engine mutation score **96.96%** (floor 95). Line coverage when the evaluators were finished: `GradingEvaluator` 97.6%, `SchemeValidator` 99%. The ledger does not exist yet.
- Coverage floors for the other new code were not measured.
- Browser runs, headless Chrome on the test database with fake data: 50 learners entered offline and synced once on reconnect, still there after reload, local copy removed at sign-out; ratings, comment bank and progress pages with no errors at phone width.
- The six newest migrations roll back and re-apply on MySQL.

## Tenant isolation added

- Tables: `grading_schemes`, `assessments`, `assessment_results`, `assessment_events`, `sync_operations`, `learner_ratings`, `learner_comments`, `comment_bank_entries`, `national_results`. All carry `tenant_id`, composite foreign keys where they reference tenant rows, and a tenant-scoped model with a factory.
- Routes: `/grading`, `/assessments`, `/assessments/{assessment}/marks`, `/ratings`, `/ratings/comments`, `/national-results`, `/national-results/template`, `/progress/{learner}`, and the two `/api/v1/sync/assessments/...` endpoints.
- No new queued jobs.

## Boost

The `laravel-boost` MCP server did not connect (timeout) for much of the phase, so APIs were checked against the installed source. Updated: `grading-engine`, `offline-islands` and `cbc-assessment` skills and the code-structure guideline.

## Deviations from the plan

- Infection could not run this Pest version, so mutation testing uses Pest's own (ADR-0003). Infection is still listed as a dependency and can be removed with the owner's agreement.
- Rating, national-result and progress screens are reached from the Assessments page rather than the main menu.
- New dependencies: `dexie` and `fake-indexeddb` (both Apache-2.0), as planned.

## Assumptions to confirm

- Subject teachers see only names and admission numbers, for classes they teach (answers Q36 as agreed).
- Class teachers rate and comment on their own class; subject teachers do not.
- Heads of department and the Director of Studies lock and unlock; nobody unlocks their own submission.
- The estimate rules in Q39: SBA from Grades 7 and 8, KPSEA as the mean of its subjects, subjects matched by name, submitted and locked marks only.
- `BE2` starts at 0, though the notes say 1-10.

## Tech debt and limits

- The mark page cannot be opened without a connection; an open one keeps working. A service worker is Phase 8.
- Marks still unsent on a phone when the assessment is submitted are refused and shown as not saved.
- Names and marks stay in the browser until sign-out, which matters on shared computers.
- Not yet tried on a real phone or a weak mobile network. No Pest browser test (Q18).
- Ratings and comments need a connection and have no sign-off step (Phase 5).
- Schemes cloned before the estimate inputs were added show no estimate until cloned again.
- Swahili strings need native-speaker review.

## Open questions

Q38 (official competency, value and issue lists) and Q39 (KJSEA estimate rules), plus the earlier Q37 (curriculum designs). See `docs/OPEN-QUESTIONS.md`. KNEC circulars and sample KJSEA sheets are items 4 and 2 in `docs/reference/README.md`.

## Risks for the next phase

- Phase 5 reports depend on real grading values, rating lists and sample report forms. Without them, layouts and numbers stay provisional.
- Existing schools' roles do not receive the new abilities automatically; only newly provisioned (or re-seeded) schools do. This needs a role-update step before any real deployment.

## Gate checklist result

| Gate item | Result |
|---|---|
| PHP and TS evaluators agree on every fixture | Met |
| Engine coverage at least 95% and mutation floor | Met |
| A published scheme change alters no existing result | Met for stored results (tested); reports arrive in Phase 5 |
| Grid usable offline for a class of 50 | Met in a headless browser; not tried on a real phone |
| Human validates grading outputs on sample KJSEA sheets | **Open**: no sample sheets supplied |
| `composer verify` | Passed: Pint, Larastan, 1,049 PHP tests, lint, typecheck, 278 Vitest tests, build |
