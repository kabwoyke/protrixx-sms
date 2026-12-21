# Phase 4B report: assessment engine (8-4-4 legacy)

Date: 2026-12-21. Status: **approved** on 2026-12-21, with the sample mark sheet check still open.

## Summary

A school can set up Form exams with several papers per subject, enter marks on the existing grid (also offline), see grades, mean grades and positions, and bring in old results as read-only history.

**The grading values are not verified.** No KNEC rule or sample mark sheet was supplied. The boundaries are placeholders and the mean grade rule is from memory, so the gate is not met and no result here should reach a real report.

## What shipped

All six checklist items are ticked.

- Templates `kcse-12-point` and `legacy-primary-kcpe-500` (both stubs); a `mean_grade` rule inside the scheme.
- Exams: CAT, mid-term, end-term, mock and combined (weighted from other exams). Each paper of each class is an ordinary assessment.
- Exempt ("EX") beside absent, in the grid, sync API and offline store.
- Results: subject grades, best-N mean grade, class and form positions (1, 2, 2, 4), subject positions and means, change against an earlier exam, CSV download.
- Ranking settings: 8-4-4 on, CBC off (the CBC one is stored and first read in Phase 5).
- Old results: check, import, undo and download as CSV; shown on the learner record; covered by export, erasure and import rollback.

## Demo script

`php artisan migrate:fresh --seed` (wipes local data). Password `123456`, school `demo-secondary.localhost`.

1. `director-of-studies2@gmail.com`: **Assessments → 8-4-4 exams**; open the results of **Demo end term** and compare with the mid-term.
2. Create a CAT, give Demo Mathematics two papers, save.
3. `subject-teacher2@gmail.com`: enter marks for both papers (try `AB` and `EX`, with the network off), then submit.
4. `director-of-studies2@gmail.com`: results again; then **Assessments → Old results**.

## Tests and coverage

- Pest: 1,176 of 1,176 pass. Vitest: 351 of 351. Pint, Larastan, ESLint, `tsc` and the build pass.
- These passed as separate runs. The one `composer verify` run failed on two settings tests that did not list the new toggles; they were fixed, and the steps it had not reached were then run one by one.
- Grading mutation score **98.06%** (774 mutations, floor 95). Line coverage for the new code was not measured.
- The three new migrations roll back and re-apply on MySQL.
- Browser run (headless Chrome, test database, fake data): created a CAT, entered two papers offline for eight learners including AB and EX, reconnected, submitted. Percentages, positions and the subject mean matched a hand calculation, as did one seeded seven-subject mean grade. The exams and old-results pages have no sideways scroll at phone width.

## Tenant isolation added

- Tables: `exams`, `exam_subjects`, `archive_batches`, `archive_results`; new columns on `subjects`, `assessments` and `assessment_results`.
- Routes: `/exams`, `/exams/{exam}`, `/exams/{exam}/results`, `/exams/{exam}/results.csv`, `/archive`, `/archive/export`.
- No new queued jobs.

## Boost

The `laravel-boost` MCP server did not connect, so APIs were checked against installed source. `boost:update` hung when run normally and finished with `--no-discover --no-interaction`. Updated: `kcse-8-4-4`, `grading-engine` and `offline-islands` skills, ADR-0003.

## Deviations from the plan

- `composer verify` was not run after every task; targeted tests were, and the full checks at the end.
- `brick/math` is now used directly by the grading engine. It was already installed through Laravel but is not listed in `composer.json`. Adding it needs your agreement.

## Tech debt and limits

- Results are worked out on every view. Stored report snapshots are Phase 5.
- A combined exam uses the newest component's scheme.
- Old results are imported in the request, up to 10,000 rows.
- Not tried on a real phone. No Pest browser test (Q18). Swahili strings need native-speaker review.

## Open questions

Q40 (boundaries and mean grade rule), Q41 (absent, exempt, paper combination), Q42 (archive file layout), Q43 (who sees results). See `docs/OPEN-QUESTIONS.md`.

## Risks for the next phase

- Reports need real grading values and sample report forms.
- **Existing schools' roles do not get the abilities added since 4A.** Seen in this phase: on a database seeded earlier, the Director of Studies gets "Not allowed" on the exams page. A role-update step is needed before any deployment.
- Phases 4A and 4B are not committed.

## Gate checklist result

| Gate item | Result |
|---|---|
| Outputs match human-supplied sample mark sheets exactly | **Open**: none supplied |
| Ranking tie cases tested | Met |
| Archive import round-trips | Met with our own layout |
| `composer verify` | Each step passes; not re-run as one command (see above) |
