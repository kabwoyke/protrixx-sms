# Phase 7 — Communication and attendance (≈2–3 weeks) — **MVP gate**

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: sms-notifications, offline-islands.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [ ] Messaging: templates with merge fields (en/sw), audience builder (class, level, arrears, custom), scheduled/bulk SMS, delivery receipts, SMS credit ledger with low-balance alerts, cost estimate before send, quiet hours, opt-outs; email; in-app notices
- [ ] Automated notifications: fee receipt, balance reminder, results published, absence alert, event reminder
- [ ] Attendance: daily and per-lesson registers (fast tap UI, offline capable), absence reasons, lateness, pattern reports, guardian SMS on absence
- [ ] Notice board, events, circulars with attachments
- [ ] MVP end-to-end demo script (admit learner → timetable → enter marks → report card → invoice → M-Pesa payment → SMS receipt)
- [ ] Pilot readiness checklist: backups, monitoring, support runbook, training materials outline, data-processing agreement template

**Gate (MVP):** end-to-end demo passes unattended in e2e tests; pilot readiness checklist complete; human sign-off to onboard pilot schools.
