# ADR-0012: Curriculum catalogue and its file format

- **Status:** Accepted (Phase 3 plan, approved by the owner on 2026-12-20)
- **Date:** 2026-12-20

## Decisions

- The catalogue (subjects, strands, sub-strands, learning outcomes) is shared by all schools and has no `tenant_id`. Schools will hold their own subject list that points at it, so their own subjects and the catalogue never mix.
- It is written only by `php artisan curriculum:load`. Entries missing from a file are retired, never deleted.
- One JSON file per curriculum (`cbc` or `844`) and level band (the keys of `config('kenya.levels')`), in `docs/reference/kicd/`. Where there is none, the file in `database/curriculum/stubs/` is used and its subjects are flagged `is_stub`.

```json
{
  "curriculum": "cbc", "band": "lower_primary", "version": "2024", "source": "KICD design, file name or circular",
  "subjects": [{ "code": "x", "name": "...", "group": null, "pathway": null,
    "strands": [{ "code": "1", "name": "...", "sub_strands": [{ "code": "1.1", "name": "...",
      "outcomes": [{ "code": "1.1.1", "text": "..." }] }] }] }]
}
```

## Consequences

- Real KICD designs are PDFs: someone has to turn them into this format and check them (the Phase 3 gate).
- Keep the same subject codes when replacing a file, or schools' choices will point at retired subjects.
