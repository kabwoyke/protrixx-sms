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

## How it is built (Phase 4B)

- `exams` + `exam_subjects`. Every paper of every class is an ordinary `Assessment` (`exam_id`, `paper_number`), so marks, submit, lock and offline entry are the 4A grid. Never add a second entry path.
- A school publishes one scheme per set of boundaries and picks it per exam subject. The exam's own scheme holds the `mean_grade` rule. Subjects play their part through `subjects.exam_role`; no subject names in code.
- `ExamResults` computes on read from submitted and locked sheets only and stores nothing. `ResultsVisibility` narrows it: managers all, class teachers their class, subject teachers their subject.
- Absent and exempt: an absent or blank paper leaves the subject incomplete; an exempt paper is left out and the rest rescaled; a mean grade that cannot be made is unranked. STUB rules (OPEN-QUESTIONS Q41).
- Archive: `archive_batches`, `archive_results` (read-only by trigger; roll back, never edit). Layout in `ArchiveColumns`. It hangs off learners through `LearnerResults`, so export, erasure and import rollback cover it.
