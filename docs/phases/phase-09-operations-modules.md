# Phase 9 — Operations modules (≈4–5 weeks, each behind a feature flag)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: data-protection-kenya, fees-and-ledger, tenancy-testing.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [ ] Boarding: dormitories, bed allocation, exeat/leave, roll call, boarding checklist
- [ ] Transport: routes, vehicles, drivers, stops, learner assignment, fee link, trip logs
- [ ] Library: catalogue, loans, fines, textbook issuance
- [ ] Stores and assets: requisitions, receipts, issues, stock levels
- [ ] Health/sickbay: visits, medication records, parent notification (restricted access)
- [ ] Discipline and guidance/counselling: incidents, sanctions, confidential notes (strict access)
- [ ] Co-curricular: clubs, sports, Community Service Learning projects, talent portfolio
- [ ] HR and payroll-lite (optional): leave, staff attendance, payslips from effective-dated statutory tables

**Gate:** each module has RBAC tests, an audit trail, and sample data; sensitive modules verified for access restriction.
