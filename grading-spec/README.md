# grading-spec

One specification, two implementations. Grading rules are **data** here; the evaluators are generic.

- `schema.json`: JSON Schema (2020-12) for a grading scheme.
- `schemes/`: scheme templates schools clone (see its README).
- `fixtures/*.json`: golden cases run by **both** the PHP evaluator (`app/Domain/Assessment/Grading`, authoritative) and the TypeScript evaluator (`resources/js/lib/grading`, advisory previews). If they disagree, the PHP result is right and the TypeScript is fixed. CI fails when either diverges.

## Numbers are decimal strings

Scores, bounds and points are strings like `"74.5"`: up to 9 whole digits and 6 decimals, no sign, no exponent. JSON numbers are rejected (`invalid_score`) because binary floats cannot be compared exactly across PHP and JavaScript. Both evaluators parse to integers scaled by 10^6, so rounding is exact and identical.

## What is evaluated

| Operation | Input | Fixture `kind` |
|---|---|---|
| a mark to a band | one mark or `null` | `evaluate` |
| a mark out of a total (1 to 1000) | mark, total | `out_of` |
| a level entered directly | a band code or `null` | `level` |
| several marks of one subject (`aggregation`: mean or best N) | list of marks | `aggregate` |
| named components (`weighting`) | component => mark | `weighted` |
| papers into one subject score (`sum` or `weighted`); also combined exams | method, papers | `papers` |
| 8-4-4 mean grade (`mean_grade`), **PHP only** | subjects with role, points, marks | `mean_grade` |
| positions with shared places (1, 2, 2, 4), **PHP only** | points and marks | `rank` |

Paper and mean grade results also use `exempt`, and the errors `invalid_method`, `invalid_papers` and `no_mean_grade`. Validation also reports `duplicate_role` and `mean_grade_points` for a `mean_grade` rule.

Results: `graded` (band, points, and `rounded` when a mark was given), `absent`, `incomplete` (too few marks for best N, or a weighted component `missing`), or `error` (`invalid_scheme`, `invalid_score`, `out_of_range`, `unknown_band`, `unknown_component`, `no_aggregation`, `no_weighting`, `invalid_total`). A missing mark is never zero. Combined marks are rounded once, from the exact ratio.

## Scheme invariants (validation error codes)

`invalid_structure`, `weighting_sum` (percentages must add to exactly 100), `duplicate_component`, `invalid_band` (min above max), `duplicate_band_code`, `bound_precision` (a bound has more decimals than `rounding.decimals`), `bands_overlap`, `bands_gap` (adjacent bands must differ by exactly one rounding step), `scale_not_covered`, `bands_outside_scale`, `points_not_monotonic` (points never fall as marks rise). Errors found inside a single band (`invalid_band`, `bound_precision`, `duplicate_band_code`) are reported on their own: cross-band checks are skipped until those are fixed, so one mistake does not cascade into noise. `scale_not_covered` means the bands start above the scale minimum or stop below its maximum; `bands_outside_scale` means a band reaches past either end. An invalid scheme refuses to grade (`invalid_scheme`).

## Fixture format

```jsonc
{
  "description": "…",
  "kind": "evaluate",                 // or "validate"
  "scheme": { … },                    // evaluate: the scheme under test
  "cases": [
    {
      "name": "…",
      "overrides": { "rounding": { … } },   // optional: replaces whole top-level scheme keys
      "input": { "score": "74.5" },         // evaluate
      "expected": { "status": "graded", … } // evaluate
    }
  ]
}
```

A fixture may name a template with `schemeFile` instead of carrying a `scheme`. `validate` fixtures use `base` instead of `scheme` and `expectedErrors` (a sorted list of codes) instead of `input` and `expected`.

Fixtures that use made-up data say so in `description`, carry `"synthetic": true` and `"status": "test"`, and are never real grading rules.

## Changing a rule

Follow `.ai/skills/grading-engine/SKILL.md`: add fixtures first (band edges, rounding edges, absent values), make PHP pass (`composer test`), then TypeScript (`npm run test`).
