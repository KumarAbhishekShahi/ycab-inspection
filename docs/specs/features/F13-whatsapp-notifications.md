# F13 — WhatsApp Cloud API notifications

Status: Spec   ·   Phase: 3   ·   Owner: Owner   ·   Effort: 2–3 d   ·   Depends on: F05, F07, F08

## Why (problem + evidence)
Sharing is manual (wa.me): someone must remember to send, and nobody knows whether it arrived. Per the
roadmap, build only if wa.me links prove insufficient.

## Scope
- In: template messages for chosen events, consent and opt-out, a send queue with a cron worker,
  delivery status, a fake provider for testing. The wa.me button stays.
- Out: two-way chat or inbox, marketing or bulk messages, chatbots, SMS, AMC reminders (F16).

## User stories
- As a customer who agreed, I receive my report link and install date on WhatsApp.
- As office staff, I see whether each message was sent, delivered, read or failed.
- As the owner, I can switch it all off and fall back to manual sharing.

## Acceptance criteria
- AC-1 [ASSUMPTION] Events: report ready (customer, with report link), install scheduled or date changed
  (customer), new pre-check (one configured staff number).
- AC-2 A customer is messaged only with recorded consent (time and text version); without it the message
  is not queued and staff see "No consent, share manually".
- AC-3 A STOP reply withdraws consent for that number and cancels its queued messages.
- AC-4 `wa.provider` is `off` (default), `fake` or `cloud`; `off` changes nothing on screen or in data.
- AC-5 Saving or finalising never waits for WhatsApp: messages are queued and a cron worker sends them.
- AC-6 A temporary failure is retried at most 3 times; then it shows as failed with the reason and a
  manual share button. One event never sends twice.
- AC-7 Delivery status is updated by a webhook that rejects calls without a valid signature.
- AC-8 [ASSUMPTION] A daily cap (`wa.daily_cap`, default 100) limits cost; over it, messages wait.
- AC-9 Messages carry no address or photos; the report link expires as in F05.
- AC-10 Keys live only in `config.php`; logs hold no token and only the last 4 digits of a number.
- AC-11 Each send, failure and consent change is in `audit_log`.

## Design notes
- Outside setup, needed first: Meta business verification, a sender number, approved templates, and
  acceptance of per-message charges. Verify current terms and prices when implementing.
- The webhook is a POST from Meta, so it cannot carry a CSRF token. It is checked by signature
  instead; this exception to the constitution needs approval.
- Consent: a tick box on the inspection form (unticked) and the F08 consent text naming WhatsApp.
- `scripts/wa_worker.php`: lock file, ≤50 s per run, cron every 3 minutes (as `ai_worker.php`).

## Data
Planned `db/migrations/009_whatsapp.sql`: `wa_messages` (id, event, inspection_id, precheck_id, mobile,
template, status, attempts, provider_id, error, run_after, created_at, updated_at; unique on event +
record + date) and `wa_consents` (mobile, consented_at, version, withdrawn_at).

## Files touched
`app/wa/*` · `scripts/wa_worker.php` · `public/api/wa_webhook.php` · `app/report.php` · `app/status.php` ·
`app/prechecks.php` · `app/inspections.php` · `public/inspection.php` · `public/preview.php` ·
`public/status.php` · `public/check.php` · `app/options.php` · `config.sample.php` ·
`db/migrations/009_whatsapp.sql`

## Plan → Tasks

## Test (copy into `docs/testing/test-plan.md` when done)
1. Fake provider with consent: finalise → one queued, then sent; finalise again the same day → no second.
2. No consent → nothing queued, manual share offered.
3. Forced failure → 3 tries → failed with reason.
4. Webhook with a wrong signature → 403; with a valid one → status updates; STOP → consent withdrawn.
5. `wa.provider = off` → screens and data as before.
6. Run the worker twice at once → the second exits.

## Rollback
Set `wa.provider = off`; then revert the commit. The new tables are additive.
