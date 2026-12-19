# ADR-0007: PDF generation

- **Status:** Partly adopted in Phase 2 (see ADR-0011). Remaining checks (batch memory and time, print CSS) are done in Phase 5.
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
