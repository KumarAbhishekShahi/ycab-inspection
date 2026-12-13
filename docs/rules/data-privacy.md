# Data privacy rules (PRV-xx) — DPDP Act 2023 + DPDP Rules 2025

Context: the DPDP Rules 2025 were notified on 13–14 Nov 2025 with a phased roll-out of up to 18 months
(most fiduciary obligations — notice, security safeguards, breach notification, retention/erasure —
apply from ≈ May 2027). We build to them **now**: cheaper than retrofitting, and our customers are HNIs.
Not legal advice — the business should confirm obligations with a lawyer.

We are the **Data Fiduciary** for customer data; hosting, email and AI providers are **Data Processors**.

## Collection & notice
- PRV-01 ★ Collect only what the report, quote or installation needs (data minimisation). New personal
  field = CR stating why.
- PRV-02 ★ Where customers submit data (F08 and any future public page): a clear notice — what we collect,
  why, who processes it (incl. AI provider), how long we keep it, how to withdraw/erase, contact person.
- PRV-03 ★ Consent: unticked box, specific purpose, recorded with time + notice version; withdrawal as easy
  as giving it. Staff submitting on behalf of the owner confirm they are authorised.
- PRV-04 No data of children (under 18) collected.

## Use, sharing, AI
- PRV-05 ★ Use data only for the stated purpose (inspection, quote, install, service). No marketing
  without separate consent.
- PRV-06 ★ Personal data never sent to AI/LLM providers: only images (EXIF stripped, downscaled) + the
  minimum non-identifying answers (F18 AC-6). Provider terms reviewed and recorded in ADR-0007 before a
  real provider is enabled.
- PRV-07 Processors (host, email, AI) listed in `docs/compliance/controls-register.md` with what they receive.
- PRV-08 Photos: no faces/house numbers in report thumbnails where avoidable; public marketing use only
  with written customer consent.

## Storage, retention, rights
- PRV-09 ★ Personal data only in the DB and `storage/` on the production server — never in git, test
  fixtures, screenshots, issues, chat/AI prompts, personal phone galleries or email attachments beyond need.
- PRV-10 Retention [ASSUMPTION — confirm]: unconverted pre-checks 12 months; inspections & photos 3 years
  after closure or AMC end; logs 180 days (CMP-03); then delete via a cron job with an audit entry.
- PRV-11 Rights: access, correction, erasure on request within 30 days [ASSUMPTION]; admin tool to export
  or delete one person's data; request logged.
- PRV-12 Test/dev data is fake only ("Test Client", 9999999999).

## Breach
- PRV-13 ★ Suspected breach → follow `docs/compliance/incident-response.md`: inform affected people
  without delay and the Data Protection Board — initial intimation promptly, detailed report within
  72 hours of becoming aware; CERT-In within 6 hours for reportable cyber incidents (CMP-02).
