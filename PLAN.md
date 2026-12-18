# Protrixx SMS — Product & Delivery Plan

**Company:** Protrixx Tech Solutions  
**Product:** Protrixx SMS (School Management System) for Kenyan primary and secondary schools  
**Version:** 1.3 — 18 December 2026 (Laravel + Livewire + MySQL, brand colour `#149EE2`, Laravel Boost workflow)  
**Companion file:** `CLAUDE.md` (operating manual and phase checklists for Claude Code)

---

## 1. Vision and goals

Protrixx SMS is a multi-school, cloud-based platform that runs a Kenyan school end to end: admissions, learner records, curriculum and assessment, report cards, fees with M-Pesa, parent communication, and daily operations. It supports **CBC/CBE** (the main market) and the **phasing-out 8-4-4** (legacy mode) in one product.

Goals:

1. **Be correct for Kenya.** CBC performance levels, KJSEA/KPSEA records, senior school pathways, 8-4-4 KCSE grading, three-term calendars, vote heads, M-Pesa.
2. **Survive change.** Grading scales, weightings, subjects and calendars have already shifted and will shift again. They are configuration data, never hardcoded.
3. **Work on weak networks and cheap phones.** Offline-capable teacher workflows, a light parent PWA, low-data pages.
4. **Be safe with children's data.** Schools are data controllers under the Data Protection Act 2019. Protrixx is their processor and must make compliance easy.
5. **Be a SaaS business.** Multi-tenant from day one, per-learner subscription billing, low-touch onboarding.

Non-goals for v1: an LMS or e-learning content platform, a national-scale analytics product, and anything that makes Protrixx hold or move school money.

---

## 2. Market context (checked December 2026)

| Date | Event |
|---|---|
| 2023 | Last KCPE. Pioneer CBC cohort starts Grade 7 (Junior School). |
| 2025 | Pioneer cohort sits the first KJSEA (Grade 9 national assessment). |
| Jan 2026 | Pioneer cohort joins Grade 10 (Senior School) under three pathways: STEM, Social Sciences, Arts & Sports Science. Senior schools are classed as triple-pathway or double-pathway. |
| Oct–Nov 2026 | Second cohort sits KJSEA (finished 30 Oct 2026). Placement into Grade 10 for January 2027. |
| 2027 | **Last KCSE** (the current Form 2/3 cohort is the last 8-4-4 cohort). |
| 2028 (expected, confirm) | Pioneer cohort in Grade 12; first senior school exit assessment. |

**What this means for the product**

- **CBC is the product.** By 2027 the only 8-4-4 learners left are Form 4. 8-4-4 mode is real but short-lived: build it lean, and make its main long-term value the **import of historical records** (KCPE/KCSE archives, old report data).
- **Levels in play in 2027:** PP1–PP2, Grades 1–9, Grades 10–11 (new senior cohorts), and Form 4 (legacy). Which levels a school offers is **per-school configuration** (Junior School is usually hosted in primary schools, but not always).
- **Grading facts we rely on (verify against KNEC circulars before release):**
  - KJSEA reports each subject on 4 performance levels split into 8: EE1=8, EE2=7, ME1=6, ME2=5, AE1=4, AE2=3, BE1=2, BE2=1. Reported percentage bands: EE1 90–100, EE2 75–89, ME1 58–74, ME2 41–57, AE1 31–40, AE2 21–30, BE1 11–20, BE2 1–10.
  - KJSEA has **no aggregate score**; KNEC says CBC is not about ranking. KNEC reports weighting of 60% KJSEA, 20% Grade 7–8 school-based assessment, 20% KPSEA.
  - A separate April 2025 press report described a 4.0-to-0.5 points scale for the same bands. We could not confirm it as official. This conflict is exactly why grading must be data-driven.
  - KCSE (8-4-4) uses the 12-point scale: A=12 down to E=1 (A, A-, B+, B, B-, C+, C, C-, D+, D, D-, E).
- **Competition:** established Kenyan school systems exist (for example Zeraki and others). Phase 0 includes a competitor teardown; our edge is configurable CBC assessment, offline mark entry, M-Pesa reconciliation quality, and compliance tooling.

---

## 3. Users and roles

| Group | Roles |
|---|---|
| Protrixx | Super Admin, Support Agent (audited impersonation), Billing |
| School leadership | Proprietor/Owner, Principal/Head Teacher, Deputy, Director of Studies, BoM member (read-only) |
| Teaching | Class Teacher, Subject Teacher, HOD/HOS |
| Administration | Registrar/Secretary, Bursar/Accountant, Librarian, Nurse, Boarding Master/Matron, Transport Manager, Storekeeper, HR |
| Families | Parent/Guardian (multi-child), Learner (read-only, Grade 7+) |

Permissions are `resource:action` strings; roles map to permissions per school and can be customised.

---

## 4. Module scope

| Module | CBC | 8-4-4 (legacy) | Phase |
|---|---|---|---|
| Platform core (tenancy, auth, RBAC, audit) | ✔ | ✔ | 1 |
| Learner, guardian, staff records; admissions; promotion | ✔ | ✔ | 2 |
| Curriculum catalogue, pathways, subject allocation, timetable, calendar | ✔ strands/sub-strands, pathways | ✔ subjects/groups | 3 |
| Assessment engine | ✔ formative rubric, SBA, levels, core competencies, values | ✔ marks, CATs, KCSE grading, mean grade, ranking | 4A / 4B |
| Report cards, transcripts, analytics | ✔ | ✔ | 5 |
| Fees, M-Pesa, finance-lite | ✔ | ✔ | 6 |
| SMS/email/notices, attendance | ✔ | ✔ | 7 |
| Parent, teacher, learner portals; offline PWA | ✔ | ✔ | 8 |
| Boarding, transport, library, stores, health, discipline, co-curricular, payroll-lite | ✔ | ✔ | 9 |
| Mobile (installable PWA, optional native app) | ✔ | ✔ | 8 / 10 |
| Integrations, security and compliance hardening | ✔ | ✔ | 11 |
| SaaS billing, onboarding, migration, support | ✔ | ✔ | 12 |

---

## 5. Architecture

### 5.1 Stack (decisions recorded as ADRs in Phase 0)

PHP and Laravel, MySQL, with a Livewire front end (Alpine.js for client-side behaviour, no React or Vue). Pin exact versions in ADR-0001 at kickoff (latest stable Laravel, PHP 8.4 or newer, MySQL 8.4 LTS). Confirm every package below is maintained and compatible with the pinned Laravel before adopting it.

| Layer | Choice | Why |
|---|---|---|
| Language / framework | PHP 8.4+, Laravel (latest stable), `declare(strict_types=1)` | Protrixx's core skill set |
| Architecture | Modular monolith: `app/Domain/<Module>` with Actions, DTOs, Policies, Events; Pest architecture tests enforce module boundaries | One deployable, clean seams, cheap to run |
| Database | MySQL 8.4 LTS, InnoDB, utf8mb4, strict mode | Team standard; JSON columns for grading schemes and settings |
| Web UI | Livewire (latest stable) full-page components with `wire:navigate`, Alpine.js, Tailwind, Vite, Blade components (Flux UI free components if its licence suits, otherwise an in-house Blade component library; decide in ADR-0001) | PHP-only team, server-rendered HTML and small payloads suit weak networks. Livewire needs a live connection, so screens that must work offline are built as Alpine.js + Dexie "offline islands" inside Livewire pages (see 5.5) |
| Admin console | Filament (Livewire-based), Protrixx super-admin panel only, themed with the brand colour (optional, ADR-0001) | Fast to build tenant, plan and support tooling |
| API | Livewire for the web UI; JSON API under `/api/v1` with Laravel Sanctum for the offline islands, any mobile client, Daraja callbacks and the public API; OpenAPI generated by Scramble; FormRequests and API Resources | Typed, documented, versioned |
| Auth | Sanctum (SPA cookie + personal access tokens), argon2id hashing, phone OTP, optional TOTP for admins | Covers web, mobile and API clients |
| RBAC | `spatie/laravel-permission` with teams (team = school) plus Laravel Policies | Per-school role customisation |
| Tenancy | Single database with `tenant_id`, `stancl/tenancy` in single-database mode or an in-house trait (decide in ADR-0002); see 5.2 | MySQL has no row-level security |
| Queue / cache | Redis, Laravel Queues + Horizon, scheduler | SMS, PDF batches, M-Pesa callbacks, imports |
| Imports / exports | Laravel Excel (`maatwebsite/excel`), queued and chunked | Bulk learner and marks imports |
| PDF | `spatie/laravel-pdf` with Browsershot (headless Chromium) from Blade/HTML+CSS | Faithful report cards with school letterheads |
| Files | Laravel Filesystem on S3-compatible storage (local disk in dev), temporary signed URLs | Photos, documents, generated PDFs |
| Search | MySQL FULLTEXT and prefix indexes via Laravel Scout (database driver); Meilisearch later if needed | No extra infrastructure for v1 |
| Money | `brick/money` (or `moneyphp/money`), BIGINT minor units | Never floats |
| Phone numbers | `propaganistas/laravel-phone` (libphonenumber), E.164 | Kenyan formats |
| SMS | Africa's Talking (PHP SDK) behind an interface | Kenyan coverage, sender IDs, delivery reports |
| Email | SES or Resend through Laravel Mail | Receipts, reset links, reports |
| Payments | Safaricom Daraja through a small in-house client on Laravel's HTTP client (`Http::fake` in tests) | STK Push, C2B, later B2C |
| Offline | Alpine.js + Dexie (IndexedDB) offline islands, Workbox service worker (vite-plugin-pwa) | Mark entry and attendance without signal |
| Mobile | Installable PWA from Phase 8 (default). A native app in Phase 10 only if push or offline needs justify it; options without React: Flutter or NativePHP (verify maturity). Decide in ADR-0008 | Avoids a second front-end stack unless needed |
| Quality | Pest 4, Larastan (high level), Pint, Infection (mutation testing on grading and ledger), Livewire component tests (`Livewire::test`), Pest browser tests for end-to-end, Vitest for the small JS modules | Safety for rule-heavy code |
| Observability | Laravel Pulse, Telescope (local only), structured JSON logs with redaction. No SaaS error tracker (no paid services rule, 2026-12-18; Sentry dropped) | Debuggable production |
| Dev / CI | Local MySQL 8.4 (no Sail or Docker), `log` mailer and local disk in dev, GitHub Actions with a real MySQL service | Tests never run on SQLite |
| AI tooling | Laravel Boost (`--dev` only): MCP server (app info, schema, docs search, logs, tinker, database query), generated guidelines and skills. Project rules in `.ai/guidelines/`, project skills in `.ai/skills/`, Claude Code permissions and hooks in `.claude/settings.json` | Claude Code writes version-correct Laravel and inspects the real app, schema and logs instead of guessing |
| Deploy | Forge/Envoyer on a VPS or cloud (decide in ADR-0006) | Matches team ops skills |

### 5.2 Multi-tenancy (MySQL has no row-level security)

- Default: one database, `tenant_id NOT NULL` on every tenant-owned table, and every tenant-scoped unique key or index leading with `tenant_id` (for example `UNIQUE(tenant_id, admission_no)`).
- Hierarchy: `Organization` (school group, optional) → `School` (tenant) → `Campus`. Tenant resolved by subdomain or token in middleware.
- Because the database cannot enforce isolation, the **application enforces it in layers**:
  1. `BelongsToTenant` trait on every tenant model: global scope plus automatic `tenant_id` on create.
  2. Pest architecture tests: every model on a tenant table uses the trait; `withoutGlobalScopes()`, `DB::table()` and raw SQL on tenant tables are banned outside `app/Support/Tenancy` and reviewed repositories (also a PHPStan rule).
  3. A migration-lint test: every table has `tenant_id` and a tenant-leading index, or is on an explicit allowlist (global catalogues).
  4. Composite foreign keys `(tenant_id, id)` where practical, so a row can never point at another tenant's row.
  5. Queued jobs, listeners, notifications and scheduled commands carry the tenant id and restore context (`TenantAware`); tests prove it.
  6. Cache keys, file paths and search indexes are tenant-prefixed.
  7. A cross-tenant test hits every route and model as Tenant B and asserts no Tenant A data appears.
- Escape hatch: database-per-tenant mode (supported by `stancl/tenancy`) for very large groups later. Application code outside the tenancy layer must not assume a single database.

### 5.3 Grading and assessment as data (two implementations, one specification)

- A **GradingScheme** is a versioned JSON document stored in a MySQL JSON column: scale type (levels or marks), bands, points, rounding, aggregation rule (none / mean / best-N), and weighting template. Reports store the scheme version used, so old reports never change when rules change.
- The **PHP evaluator** (`app/Domain/Assessment/Grading`) is authoritative and pure (no Eloquent, no I/O). The server recomputes every level on save and on offline sync.
- A framework-free **TypeScript evaluator** (`resources/js/lib/grading`), used by the Alpine offline islands, gives teachers instant level previews while offline. Its output is advisory only.
- Both evaluators are driven by the same **golden fixtures** in `grading-spec/` (JSON input/expected output). CI fails if either diverges. Mutation testing (Infection) guards the PHP evaluator.
- Ships with templates: `cbc-4-level`, `cbc-8-level-kjsea`, `kcse-12-point`, `legacy-primary-kcpe-500`. Schools clone and tune; Protrixx can publish updates without a deploy.
- Ranking is a per-school, per-curriculum toggle (default off for CBC, on for 8-4-4).

### 5.4 Payments

- **Protrixx never holds school money.** Each school uses its **own** paybill/till; money settles directly to the school. Protrixx stores that school's Daraja credentials (encrypted, envelope encryption with KMS).
- C2B: register validation/confirmation URLs; account number = admission number, with fallback matching rules. STK Push for portal/staff-initiated payments, with status query.
- Callbacks are idempotent, authenticated, and logged raw. Unmatched payments go to a **suspense queue** for the bursar. Daily reconciliation against Daraja transaction status.
- The ledger is append-only and double-entry style; money is stored as integer cents (KES minor units).
- Each shortcode needs Daraja production go-live; plan this into school onboarding.

### 5.5 Offline strategy

Livewire pages need a live connection, so offline support is deliberately narrow:

- **Offline islands** (teacher mark entry, attendance registers) are Alpine.js + Dexie components embedded in Livewire pages. They write to IndexedDB with idempotency keys and sync through `/api/v1/sync/*` when online, never through Livewire actions. Per-cell conflict flags: last-write-wins by default, with a review screen when two edits collide.
- **Everything else is online-only.** The service worker caches the app shell and last-seen read-only pages (results, balances, notices) so the parent PWA opens without signal; actions show an offline banner and are disabled until the connection returns.
- Where a school's connectivity is too poor for even this, the fallback is Excel/CSV mark sheets (print, fill, import).

### 5.6 Hosting

Recommended: AWS `af-south-1` (Cape Town) or a Kenyan data centre, decided in Phase 0 with counsel's view on the Data Protection Act's cross-border rules. Environments: dev, staging, production. Daily backups with point-in-time recovery and a quarterly restore drill.

### 5.7 Brand and design tokens

- **Primary brand colour: `#149EE2`** (Protrixx Tech Solutions). Defined once as theme tokens (CSS variables / Tailwind theme); components never use raw hex.
- Derived ramp: 50 `#ECF8FD`, 100 `#D5EFFB`, 200 `#ABDEF8`, 300 `#72C8F3`, 400 `#3AB2EE`, **500 `#149EE2`**, 600 `#1183BB`, 700 `#0D6996`, 800 `#0A4F70`, 900 `#073850`.
- **Accessibility finding:** white text on `#149EE2` has a contrast ratio of only 2.99:1, which fails WCAG AA (4.5:1 for normal text; 3:1 for large text and UI components is also marginally missed). Rules that follow:
  - Solid primary buttons use **700** (`#0D6996`, 6.04:1 with white); hover uses 800.
  - Links and small text on white use 700. Shade 600 (4.21:1) is for large text only.
  - `#149EE2` itself is for large decorative fills, chart series, accent bars, and dark-mode accents; if a bright fill needs text, use near-black `#0B1B2B` (5.82:1).
  - Focus rings: 700 on light surfaces, 400 on dark.
- Light and dark modes. Dark surface base `#0C1322` (the navy theme colour declared on the Protrixx website).
- Performance-level colours (EE/ME/AE/BE) are separate from brand blue and always paired with a text label.
- Per-school branding (logo, accent colour) applies to documents and the parent portal header only; the staff app keeps Protrixx branding. School accent colours are auto-darkened at save time until they pass contrast checks.
- An automated contrast test over all token pairs runs in CI.
- Logo variants (dark and light backgrounds) and the brand font are human-supplied into `docs/reference/brand/`; until then use a system UI font stack.

---

## 6. Domain model (high level)

- **Tenancy/identity:** Organization, School, Campus, User, Role, Permission, Session, AuditLog, Setting, FeatureFlag.
- **People:** Learner, Guardian, LearnerGuardian, Staff, Consent, DocumentFile.
- **Academic structure:** AcademicYear, Term, Level, Stream, Enrolment, Curriculum, LearningArea/Subject, Strand, SubStrand, Pathway, SubjectCombination, SubjectAllocation, TimetablePeriod, CalendarEvent.
- **Assessment:** GradingScheme (versioned), AssessmentDefinition, AssessmentScore, CompetencyRating, ValuesRating, TeacherComment, ReportTemplate, ReportRun, ReportDocument, NationalResult (KPSEA/KJSEA/KCSE/KCPE).
- **Finance:** FeeStructure, VoteHead, Invoice, InvoiceLine, Payment, PaymentAllocation, LedgerEntry, Waiver/Bursary, Expense, MpesaTransaction, SuspenseItem.
- **Communication:** MessageTemplate, Campaign, Message, DeliveryReceipt, SmsCreditLedger, Notice.
- **Attendance and operations:** AttendanceRecord, Dormitory, BedAssignment, Route, Vehicle, LibraryItem, Loan, StockItem, SickbayVisit, Incident, Club, CslProject.
- **SaaS:** Plan, Subscription, UsageMeter, SaasInvoice.

---

## 7. Compliance and security

- **Data Protection Act 2019:** educational facilities must register with the ODPC as data controllers. The ODPC has published an education-sector guidance note and a 2025 note on processing children's data, and has fined a school KES 4.55m for publishing pupil photos without valid consent. Design consequences: a consent register (photos, data sharing, SMS), consent-gated photo display, DPIA templates, data-subject request tooling, retention rules, breach runbook, and a Data Processing Agreement template (school = controller, Protrixx = processor). Protrixx should also confirm its own ODPC registration status as a processor.
- **Access control:** least privilege, field-level restriction for health, discipline and counselling data, audited impersonation.
- **Security baseline:** argon2id, rotating refresh tokens, optional TOTP for admins, rate limiting, CSP, OWASP ASVS L2 checklist, SAST/dependency/secret scanning, external penetration test before GA.
- **No PII in logs.** Photos and documents served through short-lived signed URLs.

---

## 8. Phased roadmap

Estimates assume 2–3 engineers plus Claude Code, with a human reviewing every phase gate. Adjust as the team learns its velocity.

| Phase | Name | Est. weeks | Exit gate (summary) |
|---|---|---|---|
| 0 | Foundations and discovery | 1–2 | Stack boots with one command; CI green; ADRs written; Boost MCP connected and excluded from production installs |
| 1 | Platform core | 2–3 | Tenant isolation proven on every table; auth and RBAC tested |
| 2 | Student information system | 3 | 2,000-learner import under 60 s; admissions and promotion work |
| 3 | Academic structure | 2–3 | Catalogue seeded from supplied references; timetable without clashes |
| 4A | Assessment engine: CBC | 3–4 | Engine passes property tests; mark entry works offline |
| 4B | Assessment engine: 8-4-4 legacy | 1–2 | KCSE grading and ranking verified against sample sheets |
| 5 | Reports and analytics | 3 | A class of 50 report cards in minutes; sign-off workflow |
| 6 | Fees and M-Pesa | 4 | 10k-callback replay reconciles to zero drift |
| 7 | Communication and attendance | 2–3 | **MVP gate**: end-to-end demo and pilot readiness checklist |
| 8 | Portals and offline hardening | 3 | Parent PWA usable on 3G; Lighthouse PWA ≥ 90 |
| 9 | Operations modules | 4–5 | Each module behind a feature flag with RBAC tests |
| 10 | Mobile approach (PWA polish or native app) | 3–5 | ADR-0008 decided; push notifications working; native Android release candidate only if chosen |
| 11 | Integrations, security, compliance | 3 | Pen-test findings closed; restore drill passed; DPIA pack complete |
| 12 | Commercial launch | 3 | Subscription billing live; pilot-to-GA checklist complete |

**MVP = Phases 0–7**, about 21–27 weeks. If work starts in January 2027, plan the first pilot for **Term 3 2027**, not earlier, and keep a release freeze during exam and report weeks. If you need an earlier pilot, the fastest credible cut is: Phase 1 + 2 + 4A + 5 + 6 with Phase 3 reduced to the curriculum catalogue, and pilot in Term 2.

### Pilot plan

Recruit 3 pilot schools before Phase 5 starts: one private primary/junior school (CBC-heavy), one public secondary (Grade 10 pathways plus Form 4), and one mixed school with boarding. Weekly feedback sessions; every defect logged against a phase.

---

## 9. Working model with Claude Code

- `CLAUDE.md` is a short operating manual: where things live, the Laravel Boost protocol, the phase protocol, the current phase and the status tracker.
- Boost owns the generated block at the bottom of `CLAUDE.md`. Our rules live in `.ai/guidelines/` (always loaded, compiled into that block) and `.ai/skills/` (deep knowledge loaded only when relevant: CBC, 8-4-4, grading engine, fees and ledger, M-Pesa, tenancy testing, offline islands, report PDFs, data protection, SMS). Phase checklists live in `docs/phases/`, and only the current phase is imported into context.
- Generated Boost files are committed (a deliberate deviation from Boost's suggestion to gitignore them) so every developer and cloud session gets identical instructions. Nobody edits generated output; changes go into `.ai/` and `php artisan boost:update` regenerates.
- Boost's tinker and database tools run only against local fake data, inside tenant context.
- Claude Code works **one phase at a time**, plans first, makes small commits, writes tests with the code, and stops at each phase gate with a written report.
- A human at Protrixx approves each gate with the exact phrase `Approve Phase N` before the next starts.
- Humans own: reference data (KICD designs, sample report forms), Daraja and Africa's Talking accounts, pilot schools, legal review, penetration testing, and release decisions.
- Claude Code must never invent curriculum, grading or legal data. If a reference is missing it stubs the data, flags it in `docs/OPEN-QUESTIONS.md`, and continues.

---

## 10. Risks and mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Grading rules or subject lists change again | Wrong reports | Rules as versioned data; scheme version stored on every report; admin-editable templates |
| Poor connectivity in schools | Teachers abandon the tool | Offline-first mark entry and attendance; low-data portal |
| M-Pesa mismatches (wrong account numbers, duplicates) | Fee disputes | Suspense queue, fuzzy matching with human confirmation, immutable ledger, daily reconciliation |
| Children's data breach or consent failure | Fines, reputation | Consent register, layered tenant scoping, encryption, audit, DPIA pack, breach runbook |
| 8-4-4 window closes quickly | Wasted effort | Keep Phase 4B lean; prioritise archive import |
| Low teacher adoption | Churn | Keyboard-first grids, Swahili UI, on-site training, short videos |
| Scope creep from school requests | Late delivery | Feature flags, phase gates, public roadmap, paid customisation track |
| Single-vendor SMS or payment dependency | Outages | Provider interfaces; queued retries; status page |
| Boost tools (tinker, database query) used against real data or bypassing tenant scopes | Exposure of children's data; misleading results | Dev-only dependency, excluded from production installs and checked in CI; fake seeded demo tenants; `Tenancy::run()` and `tenant:tinker`; `record-rule` needs human approval |
| Boost output or tool names change between versions | Stale instructions | Record exposed tools in ADR-0001; `boost:update` in composer and CI; review `.ai/` each phase |
| Tenant data leak because MySQL has no row-level security | Cross-school exposure of children's data | Layered app-level scoping, architecture tests, migration lint, composite foreign keys, per-route cross-tenant tests, option to move large tenants to their own database |
| Livewire needs a live connection and every interaction is a round trip | Slow or failing screens on weak networks | Alpine for client-only behaviour; offline islands for marks and attendance; small component state; offline banner; Excel fallback |
| Large Livewire grids send heavy payloads | Sluggish mark entry | Mark grid is an Alpine island, not a Livewire table; pagination and `wire:model.blur` elsewhere |
| Livewire public properties and actions can be tampered with from the browser | Cross-tenant or privilege escalation | `#[Locked]` ids, authorization in every action, tenant-scoped re-fetch, Livewire tests as Tenant B |
| PHP and TypeScript grading evaluators drift apart | Teachers see different levels offline and online | One set of golden fixtures run in both; server recomputes; CI fails on divergence |
| Brand colour fails accessibility as text/button fill | Hard-to-read UI, AA failures | Token rules in 5.7 and automated contrast test |
| Daraja go-live delays per school | Slow onboarding | Start shortcode and go-live paperwork during sales, not at install |

---

## 11. Decisions the founders need to make

1. **Payment model:** school-owned paybill (recommended, in this plan) vs. an aggregator account that Protrixx operates (adds regulatory and liability burden).
2. **Hosting region** and written advice on cross-border data rules.
3. **Pricing:** suggested model is per-learner per-term, plus SMS credits at pass-through plus margin, plus optional onboarding fee. Validate with pilot schools.
4. **Pilot schools** (three, as described above) and a named school champion for each.
5. **Reference data:** who supplies KICD curriculum designs, sample report forms and fee structures for `docs/reference/`.
6. **Ranking policy** for CBC reports (default off; some schools will ask for it).
7. **Fee-clearance gating** of report access: keep it a default-off school setting and get legal advice on current Ministry guidance.
8. **NEMIS/KNEC integration:** no public API was confirmed in this research. Ask the Ministry/KNEC about partner access; until then, build import/export templates and validate them against real files from pilot schools.
9. **Mobile approach (Phase 10):** installable PWA only, or a native app (Flutter or NativePHP) for push notifications and stronger offline. PWA is the default; decide with pilot feedback.

---

## 12. Sources and items to verify

Verified in December 2026 research:

- Pioneer CBC cohort and Grade 10 start, three pathways, triple/double pathway schools: People Daily (peopledaily.digital), Kenya Times (thekenyatimes.com), Standard (standardmedia.co.ke), Nation (nation.africa).
- Second KJSEA cohort ended 30 Oct 2026; last KCSE in 2027: Nation, Standard.
- KJSEA 8-level points and bands, no aggregate, 60/20/20 weighting: Kenya Times, The Star (15 Dec 2025 KNEC explainer), Standard.
- Conflicting 4.0-point scale report: People Daily, 29 Apr 2025 (unconfirmed).
- KCSE 12-point scale: Kenya Times (kcse-kpsea-kjsea-knec-grading-2026).
- Data protection: ODPC (odpc.go.ke) education guidance, children's data guidance (2025), registration notes; Business Daily on mandatory registration for educational facilities; Clyde & Co note on the KES 4.55m school fine.
- Daraja products (STK Push, C2B, B2C, go-live after sandbox): Safaricom developer portal and third-party guides.

**Not verified; confirm before building the relevant phase:** Laravel Boost details (the exact MCP tool list and names for your version, where it writes generated skills, and how stable its generated output is for a CI diff check); exact Laravel, PHP and package versions and maintenance status (ADR-0001); the Protrixx brand font and logo files (the website text extract did not expose them); NEMIS import/export formats and any API; KNEC portal templates for school-based assessment upload; the exact KICD learning-area lists per level; current statutory payroll rates; current Ministry rules on withholding reports over fee arrears; the exact senior school exit assessment design for 2028.
