# Incident response (security / personal-data breach)

Fill the contacts now; drill once a year. Not legal advice — confirm duties with a lawyer.

## Contacts (fill in)
| Role | Name | Phone | Email |
|---|---|---|---|
| Incident lead (owner) | | | |
| Technical (developer/host) | | | |
| Hosting support | thefinalleap.top host | | |
| Legal adviser | | | |
| CERT-In | — | — | incident@cert-in.org.in [verify] |

## Steps
1. **Detect & log (T+0):** note time noticed, what was seen, who reported. Open
   `docs/compliance/reviews/INCIDENT-YYYY-MM-DD.md` (no personal data in the file — IDs only).
2. **Contain (≤ 1 h):** change passwords/keys (`config.php`, cPanel, DB, AI keys), disable affected
   accounts/links (`share_links`), take the public page offline if abused, keep logs (don't delete).
3. **Assess (≤ 4 h):** what data, how many people, which systems, still ongoing?
4. **Report:**
   - **CERT-In within 6 hours** of noticing, for reportable cyber incidents (CMP-02) [verify current list].
   - **Data Protection Board (DPDP Rules 2025):** initial intimation without delay; **detailed report within
     72 hours** of becoming aware (nature, extent, timing, likely impact, mitigation, notifications made).
   - **Affected people:** without delay — what happened, likely consequences, what we did, what they can
     do, contact person.
5. **Recover:** fix root cause, restore from backup if needed, smoke test, monitor.
6. **Learn (≤ 2 weeks):** post-incident review, new controls/rules via CR, update risk register.

## Typical triggers
Leaked secret (R-01) · lost engineer phone with customer photos · unauthorised access to `/storage` or
reports · AI provider/data-processor breach notice · defacement or malware on the hosting account.
