# Open questions

Items that need a human decision or supplied information. Where work had to continue, the safest assumption is stated and labelled. Q1 to Q9 come from PLAN section 11, Q10 from section 12, the rest from Phase 0.

| ID | Question | Owner | Blocks | Assumption in use |
|---|---|---|---|---|
| Q1 | **Payment model:** school-owned paybill (recommended) or an aggregator account Protrixx operates? | Founders | Phase 6 | School-owned paybill; Protrixx never holds school money (ADR-0004 draft) |
| Q2 | **Hosting region** and written advice on cross-border data rules | Founders and counsel | First staging deploy | None; ADR-0006 is a draft |
| Q3 | **Metered providers vs the no-paid-services rule.** SMS (Africa's Talking), M-Pesa Daraja (per-shortcode go-live), email (SES or Resend) cannot be free. Which are acceptable, and is hosting itself exempt? | Owner | Phases 6 and 7 | Nothing metered is added; providers sit behind interfaces; dev and test never call live services |
| Q4 | **Pricing** model (per learner per term, SMS credits, onboarding) | Founders | Commercial launch | None |
| Q5 | **Pilot schools** (three) and a named champion for each | Founders | Phases 2 to 5 | Fake seeded demo tenants only |
| Q6 | **Reference data:** who supplies KICD designs, sample report forms and fee structures | Owner | Phases 3 to 6 | Stubs, see `docs/reference/README.md` |
| Q7 | **Ranking policy** for CBC reports | Founders | Phase 5 | Per-school toggle, default off for CBC and on for 8-4-4 |
| Q8 | **Fee-clearance gating** of report access, and current Ministry guidance | Founders and counsel | Phase 5 | Per-school setting, default off |
| Q9 | **NEMIS and KNEC integration:** is partner API access possible? | Founders | Phase 11 | No API assumed; import and export templates only |
| Q10 | **Mobile approach:** PWA only or a native app | Founders, with pilot feedback | Phase 10 | PWA (ADR-0008 draft) |
| Q11 | **Items PLAN section 12 marks unverified:** NEMIS formats, KNEC portal templates, exact KICD learning-area lists per level, current statutory payroll rates, the senior school exit assessment design for 2028, KJSEA and KCSE band values | Owner (supplies sources) | Phases 3, 4A, 4B, 9 | `grading-spec/schemes/` is empty; fixtures use synthetic data only |
| Q12 | **Brand logo and font** | Owner | Phase 0 close-out | Placeholder "P" mark, system font stack |
| Q13 | **Swahili strings** are an unreviewed first draft (`lang/sw`, including `api.php` messages) | Native speaker | First pilot | Shown as is |
| Q14 | **`.env.example` still has the skeleton's SQLite defaults.** Claude Code is not permitted to read or edit `.env*`. Please set `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=protrixx-sms`, `DB_USERNAME`, `DB_PASSWORD` empty, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `MAIL_MAILER=log`, and optionally `SANCTUM_TOKEN_EXPIRATION` | Owner | Phase 0 gate (CI copies this file) | CI overrides the database settings through environment variables |
| Q15 | **`database/database.sqlite`** could not be deleted (file in use). Delete it once processes release it | Owner | Phase 0 gate | Ignored; tests use MySQL |
| Q16 | **Dedicated MySQL user** limited to `protrixx-sms` and `protrixx-sms-test`. The local server hosts other projects' databases and the app connects as `root` | Owner | Before others share this server | Tests only touch this project's databases |
| Q17 | **Horizon** skipped locally (needs `ext-pcntl`, not on Windows). Confirm Redis and Horizon are the Linux staging and production choice | Owner | Hosting decision | `database` queue in development |
| Q18 | **Browser smoke test** cannot start Playwright through the Pest browser plugin on this Windows PHP | Developer | First CI run | Runs in Linux CI only; treated as unverified until it passes there |
| Q19 | **CI has never run on GitHub** (no remote yet). The workflow is parsed and each command was run locally | Owner | Phase 0 gate: "CI green on a clean clone" | Push to a remote and read the first run |
| Q20 | **Baseline commit and branch name.** Nothing is committed (owner commits). CLAUDE.md says `main`; the repository is on `master`. Run `npm run hooks:install` to enable the git hooks | Owner | Phase 0 gate | None |
| Q21 | **Token lifetime for offline clients.** Sanctum tokens default to 30 days; offline islands may be offline longer | Owner and developer | Phase 8 | 30 days |
| Q22 | **Tenant resolution** for HTTP (subdomain or token) | Owner | Phase 1 | Not built; must run before route-model binding (ADR-0002) |
