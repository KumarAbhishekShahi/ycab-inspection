# Product context

## Business
- YOGa Clean Air (Yogan Solutions Pvt. Ltd., Gurugram). Product: YOGa Clean Air Bubble (Y-CAB).
- Y-CAB is installed OUTSIDE at a ventilation point (window glass, grill, wall core-cut, balcony).
  It draws outside air, purifies it and pushes clean air inside — unlike indoor recirculating purifiers.
- Every install is customised: area, unit count, mounting, cutting, ducting, electricals.
- Customers: HNIs and premium offices in Delhi NCR, mostly via referrals. Reputation is the key asset.
  HNIs often delegate to a house manager / PA / office admin.
- Volume [ASSUMPTION]: ~20–40 inspections/month (21 reports in Nov 2026).
- Peak season: Oct–Feb (NCR pollution).

## Today's process (as-is)
Lead by phone/WhatsApp → engineer visit → photos on personal phone → PDF report made manually →
quote → material → install. No CRM, no tracking, no single source of truth.

## Existing report layout — MUST be retained
1. Header: logo (left) + title "Inspection Report – YOGa Clean Air Bubble (Y-CAB)"
2. Client name (bold), address, Contact; date & time right-aligned (e.g. "23 Nov 2026, 12:48 pm")
3. Location Pin · Total Area at Site · Area to Cover · Total Recommended Units
4. Two-column grid: Building Type | Sealing · Leakages | AC Type · Fresh Air Provision | Site Type · Building | Outside Air
5. Site Photos (thumbnails, optional captions e.g. "1st unit")
6. Remarks (grey box)
7. Inspected by: name + phone
8. Footer (small, right): Yogan Solutions Pvt. Ltd. · +91-124-4373790 | +91-8882915302 ·
   4112, Basement, Ashok Road, DLF Phase-4, Gurugram · info@yogacleanair.com | www.yogacleanair.com

## Evidence from 21 real reports (Nov 2026) — the problems we are fixing
| # | Problem | Count |
|---|---------|-------|
| E1 | Logo broken (alt text "YOGa Clean Air Logo" shows) | 21/21 |
| E2 | Location PIN "Not provided" | 15/21 |
| E3 | Customer contact missing | 14/21 |
| E4 | Time "12:00 am" — default never changed | 3/21 |
| E5 | Bill of materials typed as free text in Remarks, same item spelled 3–4 ways | most |
| E6 | Inspector contact sometimes phone, sometimes email | several |
| E7 | PDF spills onto page 2 with only the footer | ~10/21 |
| E8 | Inconsistent file names | 21/21 |
| E9 | Annotation (box + arrow on install point) done ad hoc | some |

Materials seen in Remarks: core cut (count, 6"), glass cut, glass replacement, grill cut, plywood cut,
MS stand, LHS, RHS, electric wire (5/10 m), electric board (1–2), 8" elbow, clamps (6), flexible
duct (7 m), PVC pipe 8" (10 ft), thread rod, acrylic sheet (15×36"), ladder, glass delivery date,
phased install ("1 unit now, more later").

## New form spec from client (sections)
1 Client & Site · 2 Area & Units · 3 Technical Assessment (dropdowns) · 4 Installation Requirements ·
5 Photos (Site / Installation Location / Annotated, multiple each) · 6 Remarks · 7 Inspector ·
8 Automation (auto address+PIN, dropdowns, auto report, photos in report, preview, PDF, branding kept).
Field-level detail: `docs/specs/features/F01-inspection-form.md` and `app/options.php`.

## Client preference
Simple system, more value, faster turnaround to installation. No complex CRM.
