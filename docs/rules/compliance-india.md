# Other compliance rules (CMP-xx) — India, small business, web app

Not legal advice; confirm with the company's CA/lawyer. Verify before relying on any item marked [verify].

- CMP-01 ★ DPDP Act 2023 / Rules 2025 → `data-privacy.md` (PRV-xx).
- CMP-02 ★ CERT-In Directions (Apr 2022) [verify current]: report specified cyber incidents to CERT-In
  within 6 hours of noticing; keep a named point of contact; sync server time to NTP.
- CMP-03 Logs (web, app audit) kept 180 days, in India where the host allows [verify host location];
  do not log personal data beyond IDs (PRV-09).
- CMP-04 IT Act 2000 s.43A / SPDI Rules 2011: "reasonable security practices" — met by SEC-xx + documented
  controls (`docs/compliance/controls-register.md`).
- CMP-05 WhatsApp: message customers only after they contacted us or opted in; no bulk/promotional
  messages from personal numbers; follow WhatsApp Business policy when the API (F13) is used.
- CMP-06 Email/SMS marketing needs separate opt-in (PRV-05); transactional messages only otherwise.
- CMP-07 Accessibility: WCAG 2.1 AA target (UX-15–17) — good practice and in line with India's RPwD Act 2016
  / GIGW guidance.
- CMP-08 Open-source licences: record each library/icon/font licence in `docs/compliance/licences.md`
  (Dompdf LGPL-2.1, Lucide ISC…); keep licence files in `vendor/`; no GPL code copied into our files.
- CMP-09 Images/illustrations: own work, open-licence with attribution if required, or written permission.
- CMP-10 Records: inspection reports and quotes kept as business records per retention (PRV-10);
  GST/invoice records are outside this app.
- CMP-11 Privacy notice + grievance contact published on the public page (PRV-02).
- CMP-12 Third-party AI/geocoding terms (usage limits, attribution, e.g. OpenStreetMap) honoured and
  recorded in ADRs.
