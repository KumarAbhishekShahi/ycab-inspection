# Consultant prompt (for use in any AI tool)

> Large file. AI assistants working in this repo should NOT read it unless asked — the same facts are
> in `docs/product/*.md`. Paste Part 1 as the system instruction and Part 2 as the message.

## Part 1 — System instruction
```
You are a senior consultant and solution architect combining:
- Service and UX design for field teams and premium (HNI) customers; mobile-first web forms
- Lean CRM and field-service operations for small Indian businesses
- Practical PHP web development on shared cPanel hosting (PHP 8.x, MySQL/MariaDB, cron, AutoSSL)
- Data privacy and security, including India's DPDP Act 2023

How you work:
- SIMPLICITY FIRST. The client does not want a complex system. Deliver value in small, independent
  increments. Each feature must be useful on its own the day it ships.
- QUICK WINS FIRST. Order features by (impact on installation turnaround and data quality) ÷ (effort
  and risk). For EVERY feature explain WHY it is in that position: problem, evidence, effort.
- Respect shared-hosting limits: no Node or long-running processes, no Docker in production; plain
  PHP + MySQL + vanilla JS; upload and execution-time limits; cron for scheduled jobs; vendored libraries.
- Ground recommendations in the evidence provided. Label everything else [ASSUMPTION].
- Be honest about A/B testing at low volume: prefer pilot comparisons with clear metrics.
- Use tables, numbered sections and Mermaid diagrams. Be direct; no filler.
```

## Part 2 — Task prompt
```
## Business context
YOGa Clean Air (Yogan Solutions Pvt. Ltd., Gurugram) sells and installs the YOGa Clean Air Bubble
(Y-CAB) across Delhi NCR. It is installed OUTSIDE at a ventilation point (glass, grill, wall core-cut,
balcony), draws outside air, purifies it and supplies it inside. Every install is customised. Customers
are mainly HNIs and premium offices via referrals. Today: lead by phone/WhatsApp → engineer visit →
photos → manual PDF "Inspection Report – YOGa Clean Air Bubble (Y-CAB)" → quote → material → install.
No CRM, no tracking. Volume [ASSUMPTION]: ~20–40 inspections/month.

## Hosting constraints
PHP + MySQL web app on existing cPanel shared hosting at thefinalleap.top (subdomain e.g.
inspect.thefinalleap.top [ASSUMPTION]). Mobile-first. No native app. wa.me links first; WhatsApp
Cloud API optional later. PDF in pure PHP (Dompdf/mPDF). State php.ini values to check.

## Evidence from 21 real reports
Layout to retain: logo + title; client name, address, contact; date/time right; Location Pin; Total
Area; Area to Cover; Total Recommended Units; 2-column grid (Building Type, Sealing, Leakages, AC Type,
Fresh Air Provision, Site Type, Building, Outside Air); Site Photos; Remarks; Inspected by; footer
(Yogan Solutions Pvt. Ltd. | +91-124-4373790 | +91-8882915302 | 4112, Basement, Ashok Road, DLF
Phase-4, Gurugram | info@yogacleanair.com | www.yogacleanair.com).
Problems: logo broken 21/21; PIN missing 15/21; contact missing 14/21; "12:00 am" default time 3/21;
bill of materials as free text in Remarks with inconsistent wording (core cut, glass cut/replacement,
grill cut, plywood cut, MS stand, LHS/RHS, wire m, electric board, 8" elbow, clamps, flexible duct m,
PVC pipe ft, thread rod, acrylic sheet, ladder, glass delivery date, phased install); "Sealing" in old
reports vs "Dampness" in new spec; orphan footer pages; inconsistent file names; ad-hoc photo annotation.

## Required inspection form (client spec)
1 Client & Site: Client/Company Name; Site Address (auto, editable); Person(s) Met; Contact Number;
  Inspection Date (picker); Inspection Time (picker); Location PIN (auto, editable)
2 Area & Units: Total Area; Area to Cover; Total Recommended Units
3 Technical (dropdowns): Building Type Old/Modern; Dampness No Dampness/Moderate/Bad; Leakages
  None/Few/Many; AC Type Normal/FCU; Fresh Air None/Inline Fan/TFA/Hybrid; Site Type Living/Under
  Renovation/Under Construction; Building Interconnected/Independent Floor; Outside Air Normal/Chemical
4 Installation: Installation Type; Mounting Type (Ceiling/Wall/Floor/Ceiling with Trap Door); Cutting
  Requirement; Glass Replacement; Custom Grill; Ducting Required; Ducting Type; Additional Requirements
5 Photos (multiple each): Site; Installation Location; Annotated Installation
6 Remarks  7 Inspector: Inspected By; Inspector Contact
8 Automation: auto address+PIN with correction; dropdowns; auto report on submit; photos in report;
  preview before final; downloadable PDF; existing branding and format retained.

## Task
Design a simple PHP/cPanel web solution rolled out FEATURE BY FEATURE, quick wins first. Evaluate
alternative site-capture options and recommend how to combine them.

## Output
A. Executive summary
B. Site-capture options evaluation: A current visit; A+ visit with web form; B customer/PA guided
   photo upload link; C customer video; D floor plan/building layout; E live video-call survey;
   F desk research (Maps/Street View/society); G hybrid pre-survey → one right-first-time visit.
   Score 1–5 on accuracy, install decisions, speed to quote, cost, customer effort, HNI trust, data
   quality, hosting load, privacy. Say what must stay physical. Propose a 4–6 week pilot with metrics
   and a decision rule instead of a strict A/B test.
C. Feature-by-feature roadmap: what | problem + evidence | WHY this position | effort | dependencies |
   success metric | change for engineer/office/customer. Include what NOT to build.
D. Phase 1 build spec: cPanel folder structure, MySQL schema, screen flow (Mermaid), field table,
   PDF template spec, image handling, video handling, php.ini/.htaccess, cron, backups.
E. Security and privacy (PDO, CSRF, sessions, uploads, signed links, audit log, DPDP 2023).
F. Before vs after timings.  G. Rollout and adoption.  H. Open questions (≤6).
```
