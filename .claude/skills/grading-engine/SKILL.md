---
name: grading-engine
description: How the grading engine works and how to change it. Use when adding or changing a grading scheme, band, weighting or aggregation rule, writing golden fixtures, or touching the PHP or TypeScript evaluators.
---

# Grading engine: two implementations, one specification

## Layout

- `grading-spec/schema.json`: JSON schema for a GradingScheme (scale type, bands, points, rounding, aggregation, weighting).
- `grading-spec/schemes/*.json`: template schemes (`cbc-4-level`, `cbc-8-level-kjsea`, `kcse-12-point`, `legacy-primary-kcpe-500`).
- `grading-spec/fixtures/*.json`: golden files `{ kind, scheme|base, cases[] }`; each case has `input` and `expected` (evaluate) or `overrides` and `expectedErrors` (validate). Format and error codes: `grading-spec/README.md`.
- Scores, bounds and points are exact decimal strings (`"74.5"`), never JSON numbers or floats. Both evaluators use integers scaled by 10^6 (`ScaledDecimal.php`, `lib/grading/decimal.ts`).
- `app/Domain/Assessment/Grading/`: authoritative PHP evaluator. Pure: no Eloquent, no I/O, no framework facades.
- `resources/js/lib/grading/`: framework-free TypeScript evaluator for offline previews. Advisory only.

## Workflow to change a rule

1. Edit or add the scheme JSON and bump its version. Never mutate a published version.
2. Add golden fixtures first, including boundary values (band edges), rounding edges, absent values and weighting sums.
3. Make the PHP evaluator pass (`composer test`), then the TS evaluator (`npm run test`). Both read the same fixtures. If they disagree, the PHP result is right and the TS evaluator is fixed.
4. Run `composer test:mutation` and keep the score above the floor (95%). Survivors must be changes no test could see.
5. Confirm existing reports still reproduce from their pinned scheme version.

## Invariants

- Bands have no gaps or overlaps; points are monotonic with bands.
- Rounding is deterministic and defined in the scheme, never ambient.
- Weighting percentages sum to 100 where required.
- The server recomputes levels on every save and sync. Never trust a client-supplied level.
- A scheme's version is stored on every report and result it produced.

Scheme values come from supplied references or the cbc-assessment and kcse-8-4-4 skills. Mark unconfirmed values (verify) in the scheme metadata.

## PHP-only operations

`mean_grade` and `rank` fixtures (`GradingEvaluator::meanGrade`, `Ranker`) run in PHP only: a device never previews a mean grade or a position. `tests/js/grading.test.ts` skips those kinds by name; every other kind must exist in both languages.
