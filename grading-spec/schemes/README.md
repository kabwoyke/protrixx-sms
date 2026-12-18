# Grading scheme templates

**STUB.** Intentionally empty in Phase 0.

The real templates (`cbc-4-level`, `cbc-8-level-kjsea`, `kcse-12-point`, `legacy-primary-kcpe-500`) are added in Phases 4A and 4B from the official sources the owner supplies (KNEC circulars, KICD designs; see `docs/reference/README.md`). PLAN.md section 2 lists band values reported in the press, but they are marked "verify against KNEC circulars before release", so they are not copied here.

Until then, the only schemes in the repo are the synthetic test schemes inside `../fixtures/`. They are not Kenyan grading rules and must never be used for a real report.

Rules for adding a template:

1. It must validate against `../schema.json` and pass the invariants in `../README.md`.
2. Put unconfirmed values in the scheme's `verify` list and keep `status` at `draft` until confirmed.
3. A published version is immutable. Change a rule by adding a new `version`.
4. Add golden fixtures first, including every band edge.
