# Phase 5 report: reports and analytics (2026-12-21)

## Summary

Schools can make report cards for a class, add remarks, sign and publish them, make the PDFs in the background and download a class as a ZIP. There is an analytics screen, and transcripts, transfer and leaving letters. **One gate item is open: no sample report forms were supplied, so the layouts are provisional and there has been no pixel review.**

## What shipped

- Report engine: Blade to PDF, school letterhead, English and Kiswahili labels together. A card is drawn only from a stored snapshot, with the scheme versions it used.
- Two layouts: CBC (sections vary by level) and 8-4-4. A card not yet signed is watermarked.
- CBC term result per subject from each school's own weights by assessment type.
- One queued job per report (three tries), progress, retry, ZIP of a class, publish and unpublish.
- Class teacher remark, then head teacher remark and signature, with signature and stamp images.
- Settings: CBC weights, at-risk percentage, fee balance line and fee-clearance gating (both off; **stored only, nothing reads them until Phase 6**).
- Analytics: subject, class and stream, girls and boys, teacher and term means, level distribution, at-risk list, CSV export. 8-4-4 merit lists and subject means are on the exam results screen from Phase 4B.
- Transcript, transfer and leaving letters, made when asked for and not kept.
- `php artisan roles:add-new-abilities` gives existing schools the abilities added since Phase 4A, once.

Two checklist items stay unticked: templates "built from supplied samples", and the fee-balance line (there is no balance to print before Phase 6).

## Demo script

1. `php artisan migrate`, `php artisan roles:add-new-abilities`, `php artisan db:seed --class=DemoReportsSeeder`, then `composer dev` (it runs the queue worker).
2. In demo-secondary, as the principal: **Report cards**, choose a Form 4 class, term and exam, **Make**.
3. Add a remark to a learner, sign, **Make PDFs**, then **Publish signed**. Signing changes the card, so its PDF has to be made again.
4. **Analytics**: choose a form and term. On a learner's page, try **Transcript**.

## Tests and checks

- `composer verify` passes: Pint, Larastan (0 errors), Pest 1,201 of 1,201, Vitest 351 of 351, lint, types, build.
- Grading mutation score 98.06% (floor 95%). Coverage percentages were not measured.
- 50 report cards: generated and queued in about 1.5 s, drawn by one worker in 96 s and 97 s on two runs (Windows development machine). Memory was not measured.
- One PDF opened and checked: A4, one page for eight subjects. The trial class used the demo KCSE scheme, so it shows letter grades.
- Headless browser at phone width: remark, sign, publish, card download, ZIP download and analytics; no errors or sideways scrolling.
- The two new migrations roll back and re-apply on MySQL.
- Not checked by eye: the 8-4-4, transcript and letter PDFs (their HTML is tested), dark mode, Kiswahili screens.

## Tenant isolation coverage

- Tables `report_runs`, `reports`, `role_ability_updates`; routes for reports, card, ZIP, analytics, export and learner documents; the render job is tenant-aware.
- `reports` added to the family's data export, erasure (rows and files) and import rollback.

## Boost

The `laravel-boost` MCP server did not connect; APIs were checked against installed source. The `report-cards-pdf` skill gained the snapshot and access rules; `boost:update` was run.

## Deviations from plan

- `composer verify` was run at the end, not after each task; targeted tests ran after each.
- Analytics has no merit list of its own (see above). Trends cover the terms of one academic year.
- Report files are served through authorised controllers, not signed URLs (ADR-0007).

## Tech debt

- Analytics is worked out on every view, including each term for the trend; not timed with a large school.
- After signing, publishing or unpublishing, changed cards need **Make PDFs** again.

## Open questions

Q44 to Q48 in `docs/OPEN-QUESTIONS.md`. The Q40 KCSE rule and sample mark sheets from Phase 4B are still open.

## Risks for the next phase

- Production needs Chromium and a queue worker.
- Phases 4A, 4B, 5 and the README are all uncommitted.
- M-Pesa is a metered provider: it needs your decision before Phase 6 builds on it.

## Gate checklist

| Gate item | Result |
|---|---|
| 50 report cards in minutes | Met (under 2 minutes) |
| Pixel review against supplied samples | **Open: no samples** |
| Reports reproducible from stored scheme version | Met (snapshot, tested) |
| Analytics cross-checked against the engine in tests | Met (compared with the term results the cards print) |
