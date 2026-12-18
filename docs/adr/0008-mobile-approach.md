# ADR-0008: Mobile approach

- **Status:** DRAFT. Decided in Phase 10 with pilot feedback (PLAN section 11, item 9).
- **Date:** 2026-12-18

## Default

An **installable PWA** from Phase 8: the parent portal and the offline islands (ADR-0005) run in the browser, with the service worker caching the shell and read-only pages. No second front-end stack.

## Only if justified in Phase 10

A native app, only if push notifications or stronger offline needs cannot be met by the PWA. Without React, the candidates are Flutter or NativePHP; their maturity must be verified at that time. SMS remains the primary parent notification channel regardless (see the sms-notifications skill).

## Consequence for earlier phases

The `/api/v1` surface (Sanctum tokens, stable error codes, OpenAPI contract) is built so a native client could use it unchanged. Nothing in Phases 1 to 9 assumes a native app.
