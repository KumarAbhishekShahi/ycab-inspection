# ADR-0003 wa.me share links before WhatsApp Cloud API
Status: Accepted · 2026-12-12

**Decision.** Phase 1–2 share reports with `https://wa.me/<number>?text=<message + signed link>`.
The WhatsApp Business/Cloud API (F13) only if manual sharing proves a bottleneck.

**Why.** Free, zero approval process, no template approvals, engineers already use WhatsApp, and
the personal touch HNIs expect is kept (message comes from a known person).

**Trade-offs.** No delivery receipts or automation. Acceptable at ~20–40 inspections/month.
