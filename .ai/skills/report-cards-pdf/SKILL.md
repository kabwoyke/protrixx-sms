---
name: report-cards-pdf
description: Report cards, transcripts and other generated PDFs. Use when building report templates, batch generation, remarks and sign-off workflow, receipts, statements, ID cards, or analytics shown on reports.
---

# Reports and PDFs

- Report cards live in `app/Domain/Reports`. A card is printed only from `reports.snapshot` (built by `ReportSnapshots`); to show something new on it, add it to the snapshot and keep old snapshots rendering. Any change to a report row drops its stored file (`ReportFiles::forget`). Reach reports through `ReportAccess`, never `Report::query()` in screens or controllers: it applies class limits and leaves out restricted learners.
- Analytics (`Reports\Analytics`) is worked out from the same results the cards use; do not add a second calculation.
- Templates are Blade HTML and CSS under `resources/views/pdf/`, rendered to PDF with Browsershot (headless Chromium) through `spatie/laravel-pdf`. Use print CSS for A4, not screenshots.
- Each school has its own letterhead, logo and accent colour. The accent colour must pass contrast checks (auto-darken). Labels are bilingual (English and Kiswahili) from `lang/`.
- Templates: CBC progress reports (PP, Lower Primary, Upper Primary, Junior School, Senior School) and the 8-4-4 report form. Build from the human-supplied samples in `docs/reference/`; do not invent layouts.
- Batch generation runs on the queue: per class or stream, progress, retry, ZIP download, publish and unpublish (the parent portal arrives in Phase 8).
- Remarks workflow: class teacher, then head teacher sign-off, with signature and stamp images.
- A report stores the grading scheme version and the data snapshot used, so it can be regenerated identically.
- Fee balance on a report is a setting, default off. Withholding a report for fee arrears is a school setting, default off, pending legal advice.
- Analytics: level distribution (EE/ME/AE/BE), subject performance, term trends, teacher and subject views, gender and stream gaps, at-risk flags. CBC has no ranking by default; 8-4-4 has merit lists and subject means.
- Learner photos on documents only when consent exists.
- Test: render fixtures, compare against supplied samples visually, and check 50 reports generate in minutes.

Related skills: cbc-assessment, kcse-8-4-4, data-protection-kenya.
