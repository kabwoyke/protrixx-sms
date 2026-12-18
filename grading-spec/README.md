# grading-spec

One specification, two implementations. Grading rules are **data** here; the evaluators are generic.

- `schema.json`: JSON Schema (2020-12) for a grading scheme.
- `schemes/`: real scheme templates (empty until Phase 4; see its README).
- `fixtures/*.json`: golden cases run by **both** the PHP evaluator (`app/Domain/Assessment/Grading`, authoritative) and the TypeScript evaluator (`resources/js/lib/grading`, advisory previews). If they disagree, the PHP result is right and the TypeScript is fixed. CI fails when either diverges.

## Numbers are decimal strings

Scores, bounds and points are strings like `"74.5"`: up to 9 whole digits and 6 decimals, no sign, no exponent. JSON numbers are rejected (`invalid_score`) because binary floats cannot be compared exactly across PHP and JavaScript. Both evaluators parse to integers scaled by 10^6, so rounding is exact and identical.

## What Phase 0 evaluates

Banding only: parse the score, round it as the scheme says, check it is inside the scale, find the single band that contains it, return the band and points. `aggregation` and `weighting` exist in the format but are evaluated from Phase 4A.

Results:

| Result | Shape |
|---|---|
| graded | `{ "status": "graded", "band": code, "points": "…", "rounded": "…" }` (`rounded` printed with the scheme's decimals) |
| absent | `{ "status": "absent" }` for a `null` score: a missing mark is never treated as zero |
| error | `{ "status": "error", "code": "invalid_score" \| "out_of_range" \| "invalid_scheme" }` |

## Scheme invariants (validation error codes)

`invalid_structure`, `invalid_band` (min above max), `duplicate_band_code`, `bound_precision` (a bound has more decimals than `rounding.decimals`), `bands_overlap`, `bands_gap` (adjacent bands must differ by exactly one rounding step), `scale_not_covered`, `bands_outside_scale`, `points_not_monotonic` (points never fall as marks rise). Errors found inside a single band (`invalid_band`, `bound_precision`, `duplicate_band_code`) are reported on their own: cross-band checks are skipped until those are fixed, so one mistake does not cascade into noise. `scale_not_covered` means the bands start above the scale minimum or stop below its maximum; `bands_outside_scale` means a band reaches past either end. An invalid scheme refuses to grade (`invalid_scheme`).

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

`validate` fixtures use `base` instead of `scheme` and `expectedErrors` (a sorted list of codes) instead of `input` and `expected`.

Fixtures that use made-up data say so in `description`, carry `"synthetic": true` and `"status": "test"`, and are never real grading rules.

## Changing a rule

Follow `.ai/skills/grading-engine/SKILL.md`: add fixtures first (band edges, rounding edges, absent values), make PHP pass (`composer test`), then TypeScript (`npm run test`).
