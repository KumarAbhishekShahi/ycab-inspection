# F02 — Auto address + PIN

Status: Done · Phase: 1 · Effort: 1 d · Depends on: F01

## Why
E2: PIN missing in 15/21 reports. Typing addresses on a phone is slow and error-prone.

## Scope
- In: "Use my location" button → browser Geolocation → server-side reverse geocode → fill address +
  PIN (editable). Typing a PIN shows the locality/district to confirm. Save lat/lng.
- Out: maps, route planning.

## Design notes
- Reverse geocode via a server-side PHP proxy (`public/api/geocode.php`) so keys/user-agent stay on the
  server and results can be cached in `geo_cache` (optional).
- Provider (configurable in `config.php`): default OpenStreetMap Nominatim (free; usage policy: ≤1
  req/s, real User-Agent, attribution) — verify policy before go-live. Optional Google Geocoding key.
- PIN lookup: India Post open API (`api.postalpincode.in/pincode/{pin}`) — verify availability; on
  failure, just accept the typed PIN.
- If permission denied / timeout (8 s) / provider down → message "Couldn't fetch location — please type
  the address", form still works.

## Acceptance criteria
- AC-1 On HTTPS, tapping "Use my location" fills address and PIN within ~8 s; both stay editable.
- AC-2 Denying location permission shows a friendly message; no JS error; manual entry works.
- AC-3 Typing a valid PIN shows "Gurugram, Haryana"-style confirmation when the lookup works.
- AC-4 lat/lng saved with the inspection; never shown in the customer PDF.
- AC-5 The proxy accepts only logged-in users and rate-limits (≥1 s between calls per user).

## Plan → Tasks
- [x] T1 `app/lib/http.php`: JSON GET (curl, 6 s), JSON replies, file-based rate limit.
- [x] T2 `api/geocode.php`: POST + CSRF, login, 1 call/s per user, 1/s app-wide to Nominatim.
- [x] T3 `api/pincode.php`: login, same per-user limit, returns "District, State".
- [x] T4 Save/load `lat`,`lng` (columns exist); invalid values are dropped.
- [x] T5 Form: button, status line, hidden lat/lng, OSM attribution.
- [x] T6 `form.js`: geolocation (8 s), fill fields, PIN confirmation, fallback message.
- [x] T7 `config.sample.php`: check geocoder settings (already present).

## Files touched
`public/api/geocode.php` · `public/api/pincode.php` · `public/assets/form.js` · `app/lib/http.php` ·
`config.sample.php` (geocoder settings) · `public/inspection.php` (button, lat/lng fields) ·
`app/inspections.php` (save lat/lng)

## Test
1. Desktop Chrome → DevTools → Sensors → set location (Gurugram) → button fills fields.
2. Block location → message shown, manual entry works.
3. Type 122001 → "Gurgaon, Haryana" shown. (India Post has no record for 122098: nothing shown, typed PIN kept.)
