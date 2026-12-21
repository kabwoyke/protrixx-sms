# ADR-0003: Grading as data, with two implementations

- **Status:** Accepted (format and engine skeleton, Phase 0). Real schemes arrive in Phases 4A and 4B.
- **Date:** 2026-12-18

## Context

Kenyan grading rules have changed repeatedly (CBC levels, KJSEA bands, the end of 8-4-4), and teachers need an instant level preview while offline. A wrong level on a report is a serious error. So: rules must be data that can be versioned, and the two places that compute levels (server and offline browser) must provably agree.

## Decision

1. **A scheme is a versioned JSON document** validated by `grading-spec/schema.json`. Bands, points, rounding and scale live there; no scale, boundary or point value appears in code. Published versions are immutable; a change is a new version, and reports store the version they used.
2. **Two evaluators, one specification.** `app/Domain/Assessment/Grading` (PHP, authoritative, pure) and `resources/js/lib/grading` (TypeScript, advisory). Both run the same golden fixtures in `grading-spec/fixtures`. If they disagree, PHP is right and the TypeScript is fixed. CI fails on either.
3. **Exact decimals, never floats.** Scores, bounds and points are decimal strings (`"74.5"`). Both evaluators parse to integers scaled by 10^6, so rounding and comparison are identical in PHP and JavaScript. JSON numbers are rejected as `invalid_score`.
4. **Rounding is part of the scheme** (`half_up`, `half_even`, `down`, `up`, 0 to 3 decimals), never ambient.
5. **Bad schemes refuse to grade.** Nine invariants (gap, overlap, scale coverage, points monotonic, bound precision, duplicate codes, and so on) are checked by a validator in both languages and by fixtures, and the evaluator returns `invalid_scheme` instead of guessing.
6. **A missing mark is `absent`, not zero.**
7. **The server recomputes every level** on save and on sync; a client-supplied level is never trusted.

## What exists now

Banding only: parse, round, range-check, find the band. `aggregation` and `weighting` are in the schema but not evaluated (Phase 4A).

The fixtures use **synthetic** schemes labelled `status: test`, `synthetic: true`. They are not Kenyan grading rules. `grading-spec/schemes/` is intentionally empty (a STUB README explains why): PLAN section 2 lists KJSEA and KCSE band values, but they are marked "verify against KNEC circulars", and this project never invents grading data.

## Consequences

- Known limit: JSON Schema cannot compare two decimal strings (scale minimum against maximum). The code validators are stricter than the schema; tests assert the safe direction (anything the schema rejects, the code rejects).
- Mutation testing of `app/Domain/Assessment/Grading` (Phase 4A): `composer test:mutation`, floor 95%, using Pest's own mutation testing. Infection 0.35.16 cannot run a Pest suite here (it reads Pest's version as PHPUnit's and cannot match Pest's test names). It stays installed, unused, until its removal is approved. On Windows Pest must be started with native path separators, or every mutant fails to start and counts as caught (`tests/mutation.php`).
- When real schemes are added they must carry `source` and `verify` metadata and pass the same invariants.

## Phase 4B (8-4-4)

- `papers` (several papers into one subject score, also used to weight combined exams) exists in both evaluators. PHP uses `brick/math` and TypeScript `BigInt`, because papers out of different totals make fractions too large for plain integers.
- `meanGrade` and `Ranker` are PHP only: nothing offline shows a mean grade or a position, so a second implementation would only be something else to keep in step.
- A `mean_grade` rule is part of the scheme, so it is versioned and frozen with the boundaries.
- `grading-spec/schemes` now holds four templates, none verified against a KNEC circular.
