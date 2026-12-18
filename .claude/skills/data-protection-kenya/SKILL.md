---
name: data-protection-kenya
description: Kenya Data Protection Act 2019 duties for a school system processing children's data. Use when building consent, photos, data-subject requests, retention, health or discipline records, exports, breach handling, or the compliance pack.
---

# Data protection (Kenya)

Schools are data controllers; Protrixx is their processor. Educational facilities must register with the ODPC. The ODPC has published an education-sector guidance note and a 2025 note on children's data, and has fined a school KES 4.55m for publishing pupil photos without valid consent. Check current ODPC guidance before building each feature (verify).

## Build these as product features

- Consent register per learner and purpose (photos, data sharing, SMS) with who gave it, when, and withdrawal. Default is no consent. Photos are shown, exported or sent only with valid consent.
- Data-subject requests: export, restrict, correct, erase, with an audit trail and a safe hard-delete path.
- Retention rules per data category, enforced by a scheduled job with a log.
- Restricted categories (health, discipline, counselling): separate permissions, encryption with Eloquent `encrypted` casts and a KMS-managed key, and access logging.
- Parents see only their own children; learners only themselves. Test for IDOR on every portal endpoint.
- Breach runbook and notification support (the Act expects prompt notification; design for the 72-hour expectation).
- Compliance pack: DPIA template, privacy notice, DPA contract template (school = controller, Protrixx = processor), ODPC registration checklist.
- Hosting and cross-border transfer decisions are recorded in ADR-0006 and reviewed by counsel.

## Engineering rules

- No PII in logs, error trackers or analytics. Central redaction, tested.
- Fake data only in dev and test. Never copy production data to a developer machine.
- Exports and generated documents use short-lived signed URLs.
- Boost's tinker and database-query tools run only against local fake data.
