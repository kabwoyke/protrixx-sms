# Protrixx SMS: project overview

- Multi-tenant SaaS school management system for Kenyan primary and secondary schools, built by Protrixx Tech Solutions. CBC/CBE is the primary curriculum. 8-4-4 is a lean legacy mode (the last KCSE is in 2027) plus historical archive import.
- Stack: Laravel, Livewire with Alpine.js, Tailwind, MySQL 8.4, Redis with Horizon, Browsershot for PDFs, Africa's Talking for SMS, Safaricom Daraja for M-Pesa. Do not use React, Vue or Inertia.
- Modular monolith: `app/Domain/<Module>` (Actions, DTOs, Models, Policies, Events, Jobs), `app/Livewire/<Module>`, `app/Http/Controllers/Api/V1`. Modules call each other only through public Actions, DTOs and events; Pest architecture tests enforce this.
- Work is organised in phases (see CLAUDE.md and `docs/phases/`). Never build ahead of the current phase. Out-of-phase ideas go in `docs/BACKLOG.md`.
- Never invent curriculum, grading, legal or statutory data. Read it from `docs/reference/` or versioned configuration. If it is missing, create a stub marked `STUB`, log it in `docs/OPEN-QUESTIONS.md`, and continue.
- Deep knowledge lives in skills (cbc-assessment, kcse-8-4-4, grading-engine, fees-and-ledger, mpesa-daraja, tenancy-testing, offline-islands, report-cards-pdf, data-protection-kenya, sms-notifications). Load the relevant skill before working in that area.
