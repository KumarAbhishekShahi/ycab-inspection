# F16 — After installation: photos, commissioning, filter and AMC reminders, referral

Status: Spec   ·   Phase: 3   ·   Owner: Owner   ·   Effort: 3 d   ·   Depends on: F04, F07 (F13 optional)

## Why (problem + evidence)
The record ends at the report: nothing proves the unit was installed and working, and nobody is reminded
about filters or AMC. That loses repeat revenue and referrals. Build after the basics work.

## Scope
- In: after-install photos; a commissioning checklist; filter and AMC due dates with a daily cron
  reminder; a referral message with a tracked `/check` link.
- Out: AMC contracts, billing or payment, technician scheduling, customer login, e-signature, automatic
  referral rewards.

## User stories
- As an installer, I record the checklist and photos on my phone when the job is done.
- As office staff, I see whose filter or AMC is due and contact them in time.
- As the owner, I can ask a happy customer for a referral and see which leads came from it.

## Acceptance criteria
- AC-1 Given stage Install Scheduled or Installed, the inspection's engineer, office and admin can add
  "After Installation Photos" (F04 rules) even though the report is final; other categories stay locked.
- AC-2 [ASSUMPTION] Checklist items (unit powers on, airflow checked, sealing complete, no leakage,
  area cleaned, customer shown filter care) are in `app/options.php`, each Yes, No or Not applicable.
- AC-3 [ASSUMPTION] Commissioning is complete when every item is answered and there is ≥1 after photo;
  "No" needs a note. It records who and when, and does not change the report.
- AC-4 Completing it offers "Mark as Installed" (F07) if not already set.
- AC-5 [ASSUMPTION] Filter service is due 6 months and AMC 12 months after installation (`config.php`);
  office can change or stop either date.
- AC-6 A daily cron emails the office one list of items due in the next 14 days and overdue; each item
  is listed until marked done or stopped; no list, no email.
- AC-7 "Done" records the date and sets the next filter date.
- AC-8 The customer is contacted by staff (wa.me message); [ASSUMPTION] automatic messages only if F13
  is on and the customer consented.
- AC-9 "Ask for referral" opens a WhatsApp message with `/check?ref=<code>`; pre-checks arriving with
  that code show which inspection referred them.
- AC-10 A customer who declines reminders is not listed again.

## Design notes
- New pages `public/commission.php?id=` and `public/reminders.php`; script `scripts/reminder_worker.php`
  (lock file, one run a day).
- The referral code is random, so it reveals nothing about the customer.

## Data
Planned `db/migrations/012_lifecycle.sql`: `commissioning` (inspection_id, item, answer, note, user, at),
`reminders` (inspection_id, type, due_date, status, done_at), `inspections.commissioned_at`,
`inspections.referral_code`, `inspections.no_reminders`.

## Files touched
`public/commission.php` · `public/reminders.php` · `app/lifecycle.php` · `scripts/reminder_worker.php` ·
`app/lib/images.php` · `public/api/photo_upload.php` · `app/options.php` · `app/views/layout.php` ·
`public/status.php` · `public/precheck.php` · `config.sample.php` · `public/assets/css/components.css` ·
`db/migrations/012_lifecycle.sql`

## Plan → Tasks

## Test (copy into `docs/testing/test-plan.md` when done)
1. Final report, Install Scheduled: add an after photo; a site photo is refused.
2. "No" without a note → error. All answered with a photo → complete; report unchanged.
3. Set a due date in 10 days, run the worker → one email; mark done → next date set.
4. Stop reminders → not listed. No due items → no email.
5. Open the referral link, submit a pre-check → staff see the referring inspection.

## Rollback
Remove the cron job, revert the commit. New tables and columns can stay.
