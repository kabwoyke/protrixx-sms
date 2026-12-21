# Grading scheme templates

Schools clone a template, tune it and publish their own version. **Neither template is verified against a KNEC circular**: none has been supplied (`docs/reference/README.md`).

| File | Status | What it is |
|---|---|---|
| `cbc-8-level-kjsea.json` | draft | Bands, points and 60/20/20 weighting from the project notes |
| `cbc-4-level.json` | stub | Equal quarters as a placeholder; a school must set real boundaries |

The 8-4-4 templates (`kcse-12-point`, `legacy-primary-kcpe-500`) are stubs: no KNEC rule has been supplied.

Rules for changing a template:

1. It must validate against `../schema.json` and pass the invariants in `../README.md`.
2. Keep unconfirmed values in `verify` and `status` at `draft` or `stub` until confirmed.
3. A published version is immutable. Change a rule by adding a new `version`.
4. Change its `template-*.json` fixture first, including every band edge.
