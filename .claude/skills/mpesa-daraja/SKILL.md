---
name: mpesa-daraja
description: M-Pesa Daraja integration. Use when building C2B paybill or till handling, STK Push, callbacks, reconciliation, the suspense queue, or the Daraja sandbox simulator.
---

# M-Pesa (Daraja)

## Principles

- Each school uses its own paybill or till. Money settles directly to the school. Protrixx never holds school money.
- Per-school Daraja credentials are stored encrypted (Eloquent `encrypted` casts, KMS-managed key). Never log them.
- Each shortcode needs Daraja production go-live (a human task during onboarding).
- Dev and test use only a fake Daraja simulator and the Safaricom sandbox. Production drivers throw outside production.

## C2B (paybill or till)

- Register validation and confirmation URLs per school.
- Account number equals the learner's admission number. Matching has fallback rules (normalised admission number, then guardian phone) but low-confidence matches go to the suspense queue for human confirmation.
- Callback endpoints are authenticated (secret path or token plus source checks), return success quickly, store the raw payload, and process on a queue.

## STK Push (M-Pesa Express)

- Initiated from the portal or by staff. Store the CheckoutRequestID; process the callback idempotently; query status for pending requests; time out clearly.
- A pending STK request is not a payment. Only a confirmed callback or status query creates a ledger entry.

## Safety and reconciliation

- Idempotency on the M-Pesa transaction id: duplicates, out-of-order and late callbacks must not double-post.
- Daily reconciliation against Daraja transaction status; differences are surfaced, not auto-fixed.
- Test with a replay suite of at least 10,000 simulated callbacks including duplicates and reordering; ledger drift must be zero.
- Use `Http::fake()` and `Http::preventStrayRequests()`. Build a small in-house client on Laravel's HTTP client.

Related skills: fees-and-ledger, tenancy-testing (callback routes resolve the tenant from the shortcode, not from the session).
