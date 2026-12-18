# Phase 10 — Mobile approach (≈3–5 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: offline-islands, data-protection-kenya.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [ ] Write the evidence for ADR-0008 from pilot feedback (push delivery, offline needs, install friction) and ask the human to choose: **installable PWA only** (default), or a native app using Flutter or NativePHP (no React). Do not start the native branch without that decision
- [ ] If PWA only: install prompts, Web Push for results/fees/absence, offline polish for the islands, store-listing via a trusted web activity wrapper if wanted
- [ ] If native: scaffold with a typed API client generated from the OpenAPI spec; parent app (login, children, fees and pay, results, attendance, notices, push); teacher app (offline marks and attendance, sync, timetable); biometric unlock, deep links, en/sw; release pipeline (Android first, then iOS), crash reporting

**Gate:** the chosen approach passes a device matrix of low-end Android phones; offline sync verified; push notifications verified end to end.
