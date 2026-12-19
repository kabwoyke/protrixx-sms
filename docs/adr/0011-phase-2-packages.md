# ADR-0011: Packages for the student information system

- **Status:** Accepted (Phase 2 plan, approved by the owner on 2026-12-19)
- **Date:** 2026-12-19

## Context

Phase 2 needs admission letters and learner ID cards as PDFs, CSV and XLSX import and export of about 2,000 learners, and fast learner search. All three need a package, and the project rule is that every package is free and open source.

## Decisions

| Need | Choice | Version installed | Licence |
|---|---|---|---|
| PDF | `spatie/laravel-pdf` with the Browsershot driver (`spatie/browsershot`, Puppeteer from npm). Pulls ADR-0007 forward | laravel-pdf 2.14, browsershot 5.5, puppeteer (dev) | MIT, Apache-2.0 |
| Spreadsheets | `maatwebsite/excel` (PhpSpreadsheet underneath), queued and chunked | 4.0.8 | MIT |
| Search | `laravel/scout` with the database driver. `config/scout.php` defaults to `database` | 11.11 | MIT |

All three were checked with `composer require --dry-run` against Laravel 13 and PHP 8.4 before install. Browsershot rendered a test A4 PDF with the locally installed Chrome (12.9 KB).

## Consequences

- Servers that render PDFs need Node and Chromium. Set `LARAVEL_PDF_CHROME_PATH` where Chrome is not auto-detected (OPEN-QUESTIONS Q29). Puppeteer is installed with `PUPPETEER_SKIP_DOWNLOAD=1`, so it uses the system Chrome rather than a bundled one.
- Fallback if Chromium proves too heavy in staging: Dompdf for simple documents (ADR-0007).
- Scout's database driver queries the model table, so the tenant global scope still applies. A test must prove a Tenant B search never returns Tenant A rows.
- Photos use the private local disk and PHP GD, with no image package.
