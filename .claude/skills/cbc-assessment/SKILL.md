---
name: cbc-assessment
description: CBC/CBE assessment rules for Protrixx SMS. Use when building or changing formative or summative assessment, performance levels (EE/ME/AE/BE), KPSEA or KJSEA records, core competencies, SBA weighting, or CBC report content.
---

# CBC assessment

Facts below were checked in December 2026. Items marked (verify) must be confirmed against KNEC circulars before release. Never hardcode them; they belong in versioned grading schemes under `grading-spec/`.

## Performance levels

- Four levels: Exceeding Expectation (EE), Meeting Expectation (ME), Approaching Expectation (AE), Below Expectation (BE).
- KJSEA splits each level in two for eight levels and points: EE1=8, EE2=7, ME1=6, ME2=5, AE1=4, AE2=3, BE1=2, BE2=1.
- Reported percentage bands for KJSEA: EE1 90-100, EE2 75-89, ME1 58-74, ME2 41-57, AE1 31-40, AE2 21-30, BE1 11-20, BE2 1-10.
- No aggregate score and no mean score. Each subject is reported on its own.
- Reported KJSEA weighting: 60% KJSEA, 20% Grade 7-8 school-based assessment (SBA), 20% KPSEA (verify).
- A press report described a 4.0 to 0.5 points scale for the same bands. It is unconfirmed. This is why every scale is configurable data.

## What to record

- Formative assessment per learning area, strand and sub-strand using rubrics; summative assessments (opener, mid-term, end-term); projects, practicals and portfolio references.
- Core competencies, values and pertinent and contemporary issues ratings; teacher comments (English and Kiswahili comment bank).
- KPSEA (Grade 6) and KJSEA (Grade 9) results as records, by manual entry or import.
- Cumulative SBA across Grades 4-9 feeds the KJSEA weighting template.
- Senior school (Grades 10-12): pathway, subject combination, and changes with history. The exit assessment design for 2028 is not confirmed; keep it configurable.

## Rules for implementation

- Raw marks convert to levels only through the active grading scheme version. Direct level entry is also allowed.
- The server recomputes every level on save and on offline sync. Client previews are advisory.
- Reports store the scheme version used. Changing a scheme never alters an existing report.
- Ranking is off by default for CBC. A per-school toggle can enable it.
- Curriculum content (learning areas, strands, outcomes) comes from KICD curriculum designs supplied in `docs/reference/`. Never invent it.

Related skills: grading-engine (how to add schemes and fixtures), offline-islands (mark entry grid), report-cards-pdf.

## Where it lives in the code

- Assessments, marks and the sync API: `app/Domain/Assessment`; the offline grid is described in the offline-islands skill.
- Ratings: names and scale come from `RatingFramework` (`docs/reference/ratings/framework.json`, else the STUB file). Class teachers rate their own class (`RatingAccess`).
- National results are recorded as the slip states them (`SaveNationalResults`). `LearnerProgress` reads submitted and locked marks only and stores nothing; its estimate takes the weighting and `inputs` from the chosen scheme.
- Anything new that hangs off a learner goes into `LearnerResults` (export, erase, import rollback).
