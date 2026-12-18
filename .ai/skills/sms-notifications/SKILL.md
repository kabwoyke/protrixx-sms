---
name: sms-notifications
description: SMS, email and in-app messaging. Use when building templates, bulk campaigns, delivery receipts, SMS credits, quiet hours, opt-outs, automated notifications or the Africa's Talking provider.
---

# Messaging

- Africa's Talking sits behind an `SmsProvider` interface. A fake driver is used in dev and test; production drivers throw outside production.
- Per-school sender ID. Delivery reports arrive by webhook, authenticated and idempotent, and update message status.
- Each tenant has an SMS credit ledger (append-only, same rules as the fees ledger). Show a cost estimate before any bulk send and block sends when credits are insufficient. Low-balance alerts.
- Quiet hours and opt-outs are enforced centrally, not per feature.
- Templates have merge fields in English and Kiswahili. Audience builder: class, level, arrears, custom lists. Support scheduling.
- Automated notifications: fee receipt, balance reminder, results published, absence alert, event reminder.
- Phone numbers go through the shared E.164 helper. Never log numbers or message bodies containing learner data.
- Bulk sends run on the queue with rate limits and retries, restore tenant context, and are idempotent per recipient and campaign.
- Test with `Http::fake()` and the fake driver; never send real SMS from tests.
