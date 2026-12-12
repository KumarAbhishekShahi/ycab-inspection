# ADR-0006 Public pre-check page without login
Status: Proposed (with CR-0001) · 2026-12-12

**Context.** HNIs and their staff won't create accounts, and a login or OTP step would cut completion.
Until now every page except `health.php` (key) and `r.php` (signed token) required staff login.

**Decision.** `/check` accepts submissions from anyone, with no login and no OTP. Protection comes from:
write-only design (nothing can be read back publicly), honeypot + minimum fill time, rate limits per
IP and per mobile, image-only uploads re-encoded and stored outside the web root, consent recorded,
and staff review before anything happens. Personal links use hashed, expiring, single-use tokens.

**Why.** Lowest friction for the customer, which is the whole point of the feature, while keeping
the data safe: an attacker can at most add junk entries, never see other people's data.

**Trade-offs.** Some spam or fake numbers are possible; staff verify by calling. If spam becomes a
problem, add Cloudflare Turnstile (free, privacy-friendly) via a CR. Mobile OTP was rejected: SMS
cost, DLT registration in India, and lower completion.
