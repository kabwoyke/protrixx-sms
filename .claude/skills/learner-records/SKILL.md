---
name: learner-records
description: How learner records, visibility, consent, processing restriction, erasure, search, imports and lifecycle work in Protrixx SMS. Use when adding anything that shows, exports, prints, messages, imports, moves or deletes learner data, or a new table that hangs off a learner.
---

# Learner records: rules for new code

## Who may see which learner

- Start every learner query from `App\Domain\Learners\VisibleLearners` (`query()`, `constrain()`, `classes()`). Without `learners:view-all` a person sees only the classes they teach.

## Consent and restriction

- Ask `Consent\Actions\HasConsent` before any consent-based use. It already answers no while processing is restricted.
- Photos: only through `Learners\LearnerPhoto`. Never read `photo_path` or the disk for display.
- A new export, print or message must leave out learners with `processing_restricted_at` set, and needs a test for that and for the no-consent case.

## A new table that hangs off a learner

Add it to all three, with a test:
1. `Privacy\Actions\ExportLearnerData` (the family's copy)
2. `Privacy\Actions\EraseLearner` (the only hard delete of a learner)
3. `Imports\Actions\RollbackImport::touched()` (a record someone has worked on cannot be rolled back)

## Audit trail

- It is append-only, so personal values must be masked before they are written. `name` is not masked globally: a model holding a person's name overrides `auditable()` (see `Guardian`). Add new sensitive keys to `RedactSensitiveData`.

## Search

- `Learners\LearnerSearch` uses the Scout database driver. Escape `%` and `_` before the term reaches Scout.
- MySQL fills a FULLTEXT index only on commit: full-text tests go in `tests/Search` (migrated database, no wrapping transaction).

## Bulk work

- Anything that can take more than a few seconds runs in the background: add a case to `BulkOperations\BulkOperationType` and start it with `StartBulkOperation`. Show it with `<x-operation-status>`. Put ids and choices in `input`, never personal details.
- `Imports\BulkInsert` skips model events: the school is set by the helper, and you record one audit entry for the batch.
- Moving learners goes through `Classes\Actions\ApplyLifecycle` (rollover uses it too), so history is always written.

## Generated documents

- PDFs are made on request and never stored. Put the least personal data on them that does the job.
- Tests use `Pdf::fake()`; the isolation suite fakes PDF for every route.
