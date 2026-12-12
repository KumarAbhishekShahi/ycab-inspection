# Roadmap — feature by feature, quick wins first

Order = value (installation speed + data quality) ÷ effort. Each feature is useful on its own.
Status: Todo · Spec · Approved · In progress · Done. Specs exist only for the next phase (saves tokens);
write the others from `docs/specs/_template-feature.md` when picked up.

| ID | Feature | Phase | Fixes | Why at this position | Effort | Status |
|---|---|---|---|---|---|---|
| F00 | Foundation: skeleton, health check, DB migration, deploy, CI | 0 | — | Everything else needs it; proves hosting limits early | 1 d | Done |
| F01 | Mobile inspection form: all fields, dropdowns, validation, drafts | 1 | E2–E4, E6 | Replaces today's form on the visit that already happens; biggest data win, no customer change | 2–3 d | Done |
| F02 | Auto address + PIN (GPS → reverse geocode; PIN lookup) with manual edit | 1 | E2 | 15/21 reports missing PIN; tiny effort once F01 exists | 1 d | Done |
| F03 | Installation section + structured materials checklist | 1 | E5 | Stores can pick material from the report; avoids wrong/missing items at install | 1–2 d | Done |
| F04 | Photos: 3 categories, multi-upload, in-browser compression, captions, unit label | 1 | E9 (partly) | Photos are the evidence for every install decision; compression keeps hosting cheap | 2 d | Done |
| F05 | PDF report in current layout + preview + final + standard file name + wa.me share | 1 | E1, E7, E8 | The visible output; removes manual report making (hours → minutes) | 2–3 d | In progress (client logo) |
| F06 | Login (admin/engineer/office) + inspections list & search | 1 | — | Needed to protect HNI data and find reports; kept minimal | 1–2 d | Done |
| F07 | Status tracking Lead→…→Closed with history | 2 | No tracking | First real "CRM" value with no extra tool | 1–2 d | Todo |
| F08 | Public pre-check link (no login) + visit triage: customer/staff answer 7 questions + photos → remote quote / video call / visit; convert to inspection (CR-0001) | 2 (first) | Visit lag, no lead record | Removes the "call to collect basics" step and some trips; feeds F07/F11/F17. Ahead of F07 because it creates the lead data F07 tracks | 3–4 d | In progress (CR-0002 built; AC-2 timed test and real email pending) |
| F18 | AI photo check: local quality check + free vision LLM (fake provider first) judging if customer photos are sufficient/consistent; advises REMOTE OK vs VISIT (CR-0002) | 2 (with F08) | Visits for simple sites, slow photo review | Makes remote inspection trustworthy; fake provider = zero cost/risk until a free provider is approved | 3–4 d | In progress (fake built; real provider and F11 metric pending) |
| F19 | Design system + UI/UX refresh: brand colours, icons, illustrations, "How Y-CAB works" diagram, choice cards, stepper, status colours (CR-0003) | 2 | Plain UI, survey abandonment, slow form entry | Public self-survey is the HNI's first impression; one design system for all later features. Slices A (staff screens) → B (public page) → C (polish) | 8–11 d | Spec (CR-0003 Draft) |
| F09 | In-browser photo annotation (box, arrow, text) | 2 | E9 | Standardises the "mark the install point" habit | 1–2 d | Todo |
| F10 | Materials list to stores + printable install job card | 2 | E5 | Material ready before install day | 1 d | Todo |
| F11 | Simple KPI dashboard (6 KPIs) | 2 | No reporting | Pilot measurement + management view | 1–2 d | Todo |
| F12 | Offline draft save (localStorage) + resync | 3 | Weak network | Only if engineers report data loss | 2 d | Todo |
| F13 | WhatsApp Cloud API notifications | 3 | Manual sharing | Only if wa.me links prove insufficient | 2–3 d | Todo |
| F14 | Quote draft from materials + unit count | 3 | Quote lag | Needs stable F03 data first | 2–3 d | Todo |
| F15 | Unit-sizing helper (area → units) with override | 3 | Inconsistent sizing | Needs historical data | 1 d | Todo |
| F16 | Post-install photos, commissioning checklist, AMC/filter reminders (cron), referral ask | 3 | No lifecycle | Revenue + referrals after the basics work | 3 d | Todo |
| F17 | Site library: reuse past inspections by tower/society | 3 | Repeat visits | Needs ≥3 months of data | 2 d | Todo |

## Not building (and why)
- Full CRM/ERP suite — the client asked for simple; F07+F11 cover the need.
- Native mobile app — a mobile web page works on any phone with no app-store friction.
- AI image measurement — low accuracy for this use case; revisit after the F17 data exists.
- Customer self-service portal with accounts — HNIs won't create accounts; use expiring links.
