# Phase 11 — Integrations, security and compliance (≈3 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: data-protection-kenya, tenancy-testing.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [ ] NEMIS/KNEC import-export adapters built against real sample files (flag any unsupported formats)
- [ ] Public API with API keys, scopes, rate limits and webhooks for school groups
- [ ] Security hardening: OWASP ASVS L2 checklist, SAST, dependency and secret scanning, CSP, field-level encryption for health/discipline data (Eloquent `encrypted` casts, KMS-managed key), rate limiting
- [ ] Backups with point-in-time recovery; restore drill; disaster-recovery runbook
- [ ] Data-protection pack: DPIA template, privacy notice, DPA contract template, retention policy engine, breach-response runbook
- [ ] Load tests (k6): 50 tenants / 100k learners; query budgets and indexes
- [ ] Observability: dashboards, alerts, status page
- [ ] External penetration test scheduled and findings tracked

**Gate:** high/critical pen-test findings closed; restore drill passed within the stated recovery objective; DPIA pack reviewed by the human and legal counsel; load targets met.
