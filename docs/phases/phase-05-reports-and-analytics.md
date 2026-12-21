# Phase 5 — Reports and analytics (≈3 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: report-cards-pdf, cbc-assessment, kcse-8-4-4, data-protection-kenya.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [x] Report template engine: Blade HTML/CSS → PDF via Browsershot (headless Chromium); per-school letterhead; bilingual labels
- [ ] Templates: CBC progress reports (PP, Lower Primary, Upper Primary, Junior School, Senior School) and 8-4-4 report form, built from supplied samples (provisional layouts built; open until samples arrive, Q44)
- [x] Batch generation queue: per class/stream, progress, retry, ZIP download; publish/unpublish
- [x] Remarks workflow: class teacher → head teacher sign-off; signature/stamp images
- [ ] Optional fee-balance line on reports (setting, default off; the settings exist, but there is no balance to print until Phase 6). Fee-clearance gating is a setting, **default off**, pending legal advice
- [x] Analytics: level distribution (EE/ME/AE/BE), subject performance, trends across terms, teacher/subject views, gender/stream gaps, at-risk flags; 8-4-4 merit lists and subject means
- [x] Transcripts, transfer/leaving documents

**Gate:** 50 report cards generated in minutes; pixel review against supplied samples; reports reproducible from stored scheme version; analytics numbers cross-checked against the engine in tests.
