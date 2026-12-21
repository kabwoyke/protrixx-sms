# ADR-0007: PDF generation

- **Status:** Adopted. Phase 2 brought in the packages (ADR-0011); Phase 5 added report cards and measured batch time. Memory on the planned server is still unmeasured.
- **Date:** 2026-12-18

## Context

Report cards, receipts, statements and ID cards must look faithful (school letterhead, A4, print-clean) and be generated in batches of hundreds per class.

## Proposal

HTML and CSS rendered to PDF by headless Chromium, through `spatie/laravel-pdf` with Browsershot, from Blade templates. This reuses the Tailwind tokens and Blade components and handles Swahili and Latin text without a separate layout engine. Batches run on the queue and are tenant-aware. Generated files are stored under tenant-prefixed paths with temporary signed URLs.

Both packages are MIT licensed. Chromium and Puppeteer are free, but they add a Node and Chromium dependency to the server image.

## To verify before adopting (Phase 5)

- Maintenance and compatibility of `spatie/laravel-pdf` and Browsershot with Laravel 13 and PHP 8.4.
- Memory and time for a 50-report batch on the planned server size.
- That print CSS (`@page` A4, no raw hex, brand tokens) renders consistently.
- Fallback if Chromium proves too heavy: a pure-PHP renderer (for example Dompdf, LGPL) for simple documents such as receipts.

Report content must pin the grading scheme version it used (ADR-0003).

## Phase 5: what was built and measured (2026-12-21)

- A report card is drawn **only from the stored snapshot** (`reports.snapshot`), plus the school's letterhead and, once signed, the signature and stamp. Marks or schemes changed later do not alter it until the report is made again.
- Report card PDFs are **kept** as copies on the private disk under `tenants/{tenant}/reports/`, unlike other PDFs, so a class can be downloaded as a ZIP. They are served only through authorised controllers (not signed URLs), and dropped whenever the row changes, and on erasure.
- One tenant-aware job per report, three tries. 50 eight-subject reports took about 96 seconds with one worker on the Windows development machine (about 2 seconds each), about 3 MB in all.
- Print CSS is plain inline CSS with `@page { size: A4 }` and the school's accent colour; one page for eight subjects.
- Not done: memory measurements and a server-sized load test. The pure-PHP fallback was not needed.
