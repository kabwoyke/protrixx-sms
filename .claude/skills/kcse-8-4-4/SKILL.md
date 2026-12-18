---
name: kcse-8-4-4
description: 8-4-4 legacy mode rules for Protrixx SMS. Use when building exam setup, marks, KCSE-style grading, mean grade, ranking, or importing KCPE/KCSE archive records.
---

# 8-4-4 legacy mode

Keep this mode lean. In 2027 only Form 4 is live and the last KCSE is 2027. The lasting value is correct reports for Form 4 and importing historical records.

## Grading

- KCSE 12-point scale: A=12, A-=11, B+=10, B=9, B-=8, C+=7, C=6, C-=5, D+=4, D=3, D-=2, E=1.
- Schools set their own boundaries per subject or paper. Store them in a `kcse-12-point` scheme, cloned and tuned per school.
- Mean grade comes from the best-N subjects. The rule is configurable data (compulsory subjects, sciences, humanities, technical, other).
- Papers combine into a subject score through configured weights (for example sciences and languages with multiple papers).

## Exams

- Exam types: CAT, mid-term, end-term, mock. Weighted into term results by configuration.
- Absent and exempt codes are distinct from zero.
- Ranking by class, stream and form with an explicit tie policy; deviation versus the previous exam; subject mean scores.
- Ranking is on by default in this mode (per-school toggle).

## Legacy archive

- Std 1-8 and KCPE (marks out of 500) are archive-only and read-only. Import with a dry-run, a validation report and rollback.
- Reuse the shared mark-entry grid and the grading engine. Do not build a second engine.

Outputs must match human-supplied sample mark sheets exactly before the phase gate passes.

Related skills: grading-engine, report-cards-pdf.
