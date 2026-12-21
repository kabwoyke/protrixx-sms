# Protrixx SMS

Multi-tenant school management system for Kenyan primary and secondary schools, built by Protrixx Tech Solutions with Laravel, Livewire and MySQL.

This README covers setting up a development machine. For how the project is run, see [`CLAUDE.md`](CLAUDE.md) (phases, commands, rules) and [`PLAN.md`](PLAN.md) (strategy and architecture).

> Grading scales, curriculum content and other official values in this repository are unverified stubs until real references are supplied. See [`docs/OPEN-QUESTIONS.md`](docs/OPEN-QUESTIONS.md).

## Requirements

| Tool | Version | Notes |
|---|---|---|
| PHP | 8.4 | Extensions: `bcmath`, `curl`, `dom`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `zip` |
| Composer | 2 | |
| Node.js | 24 | with npm |
| MySQL | 8.4 | running locally. SQLite is not supported |
| Git | any recent | |
| Xdebug | 3 | only for `composer test:mutation` |

Redis, Docker and Sail are not needed: development uses the database for queues, cache and sessions.

## Setup

### 1. Get the code and install dependencies

```bash
git clone <repository-url> protrixxsms
cd protrixxsms
composer install
npm install
```

### 2. Create the databases

The second one is used by the tests, and its name must be exactly this (set in `phpunit.xml`).

```sql
CREATE DATABASE `protrixx-sms` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE `protrixx-sms-test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

The migrations create triggers, so the MySQL user needs the `TRIGGER` privilege.

### 3. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

In `.env`, check these:

| Setting | Value for development |
|---|---|
| `APP_URL` | `http://localhost:8000` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT` | your MySQL server, usually `127.0.0.1` and `3306` |
| `DB_DATABASE` | `protrixx-sms` |
| `DB_USERNAME`, `DB_PASSWORD` | your MySQL login |
| `PROTRIXX_CENTRAL_DOMAIN` | `localhost` |

Never commit `.env`. Development must never send real SMS or call live M-Pesa.

### 4. Build the schema and load demo data

```bash
php artisan migrate --seed
npm run build
```

The demo data is made up, and the seeders refuse to run outside `local` and `testing`.

### 5. Run it

```bash
composer dev
```

This starts the web server, a queue worker and Vite (plus the log viewer where PHP supports it). Stop it with Ctrl+C.

## Signing in

Each school has its own subdomain. `*.localhost` resolves by itself in Chrome, Edge and Firefox.

| Address | What it is |
|---|---|
| `http://localhost:8000` | Public home page |
| `http://demo-primary.localhost:8000` | Demo primary school (CBC) |
| `http://demo-secondary.localhost:8000` | Demo secondary school (includes Form 4 exams) |
| `http://localhost:8000/console` | Protrixx platform console |

Every demo account uses the password `123456`. The seeder prints the full list of logins. Some examples:

| Role | Primary | Secondary |
|---|---|---|
| Director of Studies | `director-of-studies@gmail.com` | `director-of-studies2@gmail.com` |
| Class teacher | `class-teacher@gmail.com` | `class-teacher2@gmail.com` |
| Subject teacher | `subject-teacher@gmail.com` | `subject-teacher2@gmail.com` |

The console account is `admin@gmail.com`; it asks you to set up two-step verification.

## Testing and checks

```bash
composer verify          # everything that must pass: Pint, Larastan, Pest, ESLint, tsc, Vitest, build
composer test            # PHP tests only (uses the protrixx-sms-test database)
npm run test             # JavaScript tests
composer lint            # code style check (vendor/bin/pint fixes it)
composer analyse         # static analysis
composer test:mutation   # mutation tests of the grading engine
composer openapi         # regenerate docs/openapi.json after changing the API
```

The full PHP suite takes about ten minutes. Run one test run at a time: they share a database.

Browser tests (`composer test:browser`) also need `npx playwright install chromium` and a build. They do not currently start on Windows.

To run the fast style check before every commit: `npm run hooks:install`.

## PDFs

PDFs are rendered with Chrome through Browsershot. Install a Chrome build for it once:

```bash
npx puppeteer browsers install chrome
```

To use a different Chrome or Node, set `LARAVEL_PDF_CHROME_PATH` or `LARAVEL_PDF_NODE_BINARY` in `.env`.

## Scheduled tasks

To run the scheduler locally: `php artisan schedule:work`.

## Troubleshooting

| Problem | Fix |
|---|---|
| Pages load unstyled or buttons do nothing, and Vite is not running | Delete the leftover `public/hot` file, or start `composer dev` |
| "Unable to locate file in Vite manifest" | `npm run build` |
| "Not allowed" for a role that should have access, after pulling new code | Existing school roles do not gain new abilities. In development, `php artisan migrate:fresh --seed` (this **wipes** local data) |
| Migration fails creating a trigger (MySQL error 1419) | As a MySQL administrator: `SET PERSIST log_bin_trust_function_creators = 1;` |
| `composer test:mutation` fails with "environment block size exceeds" on Windows | Run it from a shell with fewer environment variables |

## Where things are

| Path | Contents |
|---|---|
| `app/Domain/` | Business logic, one folder per module |
| `app/Livewire/` | Screens |
| `resources/js/` | TypeScript for the offline mark grid and grading preview |
| `grading-spec/` | Grading schemes and the test fixtures both engines share |
| `docs/` | Phases and reports, decisions (`adr/`), open questions |
| `.ai/` | Guidelines and skills for AI assistants (run `php artisan boost:update` after editing) |
