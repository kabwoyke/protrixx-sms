# Reference data (human-supplied)

This project never invents curriculum, grading, legal or statutory data. Real values come from files placed in this folder. Where a file is missing, the related code is a stub marked `STUB` and logged in `docs/OPEN-QUESTIONS.md`.

**Do not put real learner data here.** Samples must be anonymised or fake.

## Requested inputs

| # | What | Put it in | Needed before | Used for |
|---|---|---|---|---|
| 1 | KICD curriculum designs per level (learning areas, strands, sub-strands) | `kicd/` | Phase 3 | Subject lists and curriculum structure |
| 1b | Official core competencies, values, contemporary issues and their rating scale (format: `database/curriculum/ratings.stub.json`) | `ratings/framework.json` | Phase 4A | Termly ratings |
| 2 | Sample **CBC** report forms from pilot schools | `report-forms/cbc/` | Phase 4A and 5 | Report card layout and content |
| 3 | Sample **8-4-4** report forms | `report-forms/8-4-4/` | Phase 4B and 5 | Legacy report layout |
| 4 | KNEC circulars: KJSEA and KPSEA grading and weighting (PLAN lists values to verify, including the 60/20/20 weighting) | `knec/` | Phase 4A | CBC and KJSEA grading schemes |
| 5 | KNEC KCSE grading and mean-grade rules; KCPE archive format | `knec/` | Phase 4B | `kcse-12-point` and legacy schemes |
| 6 | Fee structure examples (vote heads, terms, boarding, bursaries) from pilot schools | `fees/` | Phase 6 | Fee structure design |
| 7 | School calendars: three terms, dates for the current and next year | `calendars/` | Phase 3 | Term calendar data |
| 8 | Sample **NEMIS** exports and imports (anonymised) | `nemis/` | Phase 2 | Import and export templates |
| 9 | **Brand assets:** logo (light and dark backgrounds) and the brand font | `brand/` | Phase 0 close-out | Replaces the placeholder mark and system font stack |
| 10 | ODPC guidance notes: education and children's data, registration | `odpc/` | Phase 11, earlier for Phase 2 consent | Consent, retention and breach runbook |
| 11 | Written legal advice: cross-border data rules for hosting; fee-clearance gating of reports | `legal/` | Before ADR-0006 and Phase 5 | Hosting decision, report gating default |
| 12 | Safaricom Daraja go-live requirements and any fees | `payments/` | Before Phase 6 | ADR-0004 |
| 13 | SMS provider terms and pricing, if a provider is chosen | `sms/` | Before Phase 7 | Provider decision (no-paid-services rule) |
| 14 | Native-speaker review of Swahili strings (`lang/sw`) | via pull request | Before first pilot | Correct Kiswahili UI |

## File conventions

- Keep the original file name and add a short `NOTES.md` beside each group saying where it came from, the date, and the version or circular number.
- Prefer machine-readable formats (CSV, JSON, XLSX) for tables; PDFs are fine as source documents.
- When a value from a file enters a scheme or a configuration, record the file in that scheme's `source` field.

## Status

Nothing has been supplied yet. All items above are open.
