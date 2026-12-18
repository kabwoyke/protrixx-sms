# Phase 8 — Portals and offline hardening (≈3 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: offline-islands, data-protection-kenya, tenancy-testing.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [ ] Parent portal (installable PWA on Livewire): phone-OTP login, multi-child switcher, fees and STK Push pay, results/reports, attendance, notices, consent management
- [ ] Teacher portal: my classes, mark entry, attendance, timetable, comments, scheme-of-work and lesson-plan uploads
- [ ] Learner portal (read-only; Grade 7+ and senior)
- [ ] Offline hardening: Workbox caching of the app shell and read-only pages, Dexie sync queue for the mark and attendance islands, conflict review UI, background sync, offline banners, Web Push notifications
- [ ] Accessibility audit (WCAG 2.1 AA) and full Kiswahili coverage
- [ ] IDOR and authorization test suite for every portal endpoint

**Gate:** Lighthouse PWA ≥ 90; core journeys pass on throttled 3G profile; zero IDOR findings in the suite.
