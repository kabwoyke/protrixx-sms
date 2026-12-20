# Phase 2 — Student information system (≈3 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: tenancy-testing, data-protection-kenya.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [x] Learner profile: bio-data, admission number (configurable format), UPI, KNEC assessment number, birth certificate no., DOB, gender, county, special needs flags, medical alerts, previous school, documents
- [x] Guardians and contacts: many-to-many, relationship, primary payer, emergency contacts, preferred language, E.164 phones
- [x] Admission workflow: application → placement/interview → admit → admission letter PDF; Grade 10 intake fields (pathway, combination)
- [x] Classes: Level (PP1…Grade 12, Form 1–4), Stream, class teacher, enrolment per academic year
- [x] Lifecycle: promote, repeat, transfer in/out, withdraw, graduate; bulk operations with history; end-of-year rollover wizard
- [x] Staff records: TSC no., employment type (TSC/BoM/private), qualifications, subjects, contracts, account invitation
- [x] Bulk import/export (CSV/XLSX): templates, dry-run, validation report, rollback; best-effort NEMIS-style export
- [x] Consent register (photos, data sharing, SMS) and data-subject request tooling (export, restrict, erase)
- [x] Search (MySQL FULLTEXT and prefix indexes via Scout database driver), filters, saved views; learner ID card PDF with QR
- [x] Learner photo upload with consent gating

**Gate:** import of 2,000 learners < 60 s with a clean error report; rollover tested on a full demo school; consent gating tested; tenant-isolation and permission tests pass.
