# F18 — AI photo check (free vision LLM, fake provider first)

Status: In progress (fake provider built 2026-12-12; real adapter and F11 metric pending) · Phase: 2 (with F08) · Effort: 3–4 d · Depends on: F08, F04
Source: `docs/specs/changes/CR-0002-remote-self-survey-and-ai-photo-check.md`

## Why
To avoid inspection visits we must trust customer photos. Staff checking every photo is slow and
inconsistent, and bad photos found days later cost a visit anyway. An automatic check tells the client
immediately "this photo is too dark / not the window / socket not visible", and tells staff whether
the photo set is sufficient and consistent with the answers. The AI only **advises**; rules and staff decide.

## User stories
- **As a client (or their staff)**, after uploading a photo I see within seconds whether it is usable
  and what to retake, so I don't get a call later asking for more.
- **As office staff**, I see for each pre-check whether the photos are sufficient, which are not and why,
  and any mismatch with the answers (e.g. "says openable window, photo shows fixed glass"), so I can
  confirm REMOTE OK or VISIT in under 2 minutes.
- **As the owner**, I can run everything with a fake AI (no cost, no data leaving our server), then switch
  to a free provider by config, and see how often the AI agreed with staff before relying on it.
- **As an engineer**, when a visit is needed, I see which facts were missing/doubtful so I check those first.

## Scope
- In: provider interface; **FakeProvider** (default); one real free-tier provider adapter behind config;
  versioned prompt + JSON output schema; local image-quality pre-check (GD: size, brightness, blur
  estimate) before any AI call; per-photo verdict; per-pre-check sufficiency summary feeding CR-0002
  rule 3; queue + cron worker; quick inline check while the client is on the page (fake/local only, or
  real provider if it answers within 8 s); staff view; agreement metrics; daily call cap; full logging.
- Out: AI measuring dimensions for quotes, AI deciding the outcome alone, video analysis, training models.

## How it works
1. Photo uploaded (F08) → resized/EXIF-stripped (F04 code) → **local quality check** (GD): resolution
   ≥ 800 px long edge, mean brightness within limits, blur score (variance of a downscaled
   Laplacian-like filter) above threshold. Fail → verdict `retake` with a plain-English tip; no AI call.
2. Pass → job in `ai_jobs`. The page asks once for an inline result (fake: instant); otherwise the cron
   worker `scripts/ai_worker.php` (every 2–5 min, max N jobs per run) processes it.
3. Provider gets: image (≤ 1024 px JPEG), slot name (e.g. `window_inside`), the client's relevant answers
   (vent point, glass type, outside sources) — **no name, phone, address**. Prompt `photo_check_v1`.
4. Output (strict JSON, validated; invalid → one retry → `error`):
   ```json
   { "slot_match": "yes|no|unsure",
     "usable": true,
     "issues": ["too_dark","blurry","subject_cut_off","not_window","socket_not_visible"],
     "observed": { "vent_point": "openable_window|fixed_glass|grill|balcony|wall|unknown",
                   "glass_hint": "normal|toughened|tinted|unknown",
                   "outside_hazard": "none|exhaust|dg_set|garbage|unknown",
                   "tape_visible": false },
     "contradictions": [{"field":"vent_point","answer":"openable_window","observed":"fixed_glass","confidence":0.8}],
     "confidence": 0.0,
     "client_tip": "Step back so the whole window frame is visible." }
   ```
5. Per-photo verdict: `ok` · `retake` (unusable/wrong subject) · `doubt` (contradiction ≥ 0.7 confidence)
   · `error` (provider failed). Pre-check summary: **sufficient** if every required slot has an `ok`
   photo and no `doubt`; otherwise **insufficient** with reasons; any `error` and nothing else wrong →
   **unavailable** (→ STAFF REVIEW).

## FakeProvider (default — "fake LLM call")
- Same interface and JSON schema as a real provider; no network; instant.
- Deterministic so tests are repeatable:
  - Local quality result drives `usable`/`issues` (real GD measurements).
  - `slot_match`: `yes` unless the uploaded file name or test-fixture map says otherwise
    (`tests/fixtures/ai_fake_map.json`: sha1 of image → canned JSON).
  - Scenario switch in config `ai.fake_scenario`: `all_ok` (default) · `insufficient` (every 2nd photo
    `retake`) · `contradiction` (window photos return `fixed_glass`) · `error` (every call fails) —
    lets staff and testers see every outcome path without real AI.
- Logs exactly like a real call (provider = `fake`, latency, prompt version) so metrics work end to end.

## Real free providers (candidates — verify limits and data terms when implementing)
| Candidate | Notes to verify |
|---|---|
| Google Gemini API (free tier) | Vision support; free-tier rate limits; free-tier data may be used to improve products |
| Groq (vision-capable open models) | Free tier limits; model availability changes often |
| OpenRouter (free vision models) | Free models rotate; per-day caps |
| Cloudflare Workers AI | Daily free allocation; vision models available |
Selection rule: first one whose terms allow this use for customer photos, with JSON output and a
p95 latency < 8 s. Decision recorded in **ADR-0007** when chosen. Keys live only in `config.php`.

## Acceptance criteria
- AC-1 `ai.provider` in config selects `fake` (default) or a real adapter; switching needs no code change.
- AC-2 Local quality check rejects a dark photo (mean brightness < threshold), a tiny photo (< 800 px) and a
  blurred photo with a specific tip, without calling any provider.
- AC-3 FakeProvider returns schema-valid JSON for every scenario; each scenario produces the matching
  CR-0002 outcome (`all_ok` → REMOTE OK when other rules pass; `insufficient`/`contradiction` → VISIT —
  information insufficient; `error` → STAFF REVIEW).
- AC-4 Client sees a per-photo result (✓ / retake + tip) within 3 s with fake; real provider results
  appear inline if ≤ 8 s, otherwise "we'll check it shortly" and the worker completes it.
- AC-5 Invalid/non-JSON provider output → retried once → `error`; never crashes the page or worker.
- AC-6 No PII sent to the provider: request payload contains only the image, slot and the listed answers
  (verified by a logged, redacted payload in local mode).
- AC-7 Daily cap (`ai.daily_cap`, default 300 calls) and per-minute rate respected; over cap → jobs wait.
- AC-8 Every call stored in `ai_checks`: provider, model, prompt version, latency, verdict, raw JSON
  (raw kept 90 days [ASSUMPTION]).
- AC-9 Staff detail shows per-photo verdicts, contradictions and the summary; staff can mark "AI wrong"
  with one tap.
- AC-10 F11 metric: AI vs staff agreement % and "remote OK but needed extra trip" count, by provider.
- AC-11 Worker is safe on shared hosting: one instance at a time (lock file), ≤ 50 s per run, resumes next run.

## Design notes
- Code: `app/ai/provider.php` (interface + factory), `app/ai/fake_provider.php`,
  `app/ai/<real>_provider.php` (one, later), `app/ai/photo_check.php` (local check, prompt, validation,
  verdict, summary), `app/ai/prompts/photo_check_v1.txt`, `scripts/ai_worker.php`,
  `public/api/ai_check.php` (inline check, public but tied to the form session + rate-limited).
- HTTP via cURL with 8 s (inline) / 20 s (worker) timeouts; TLS verify on.
- Prompt asks for JSON only, lists allowed values, says "use unknown when unsure"; temperature 0.
- Config: `ai.provider`, `ai.api_key`, `ai.model`, `ai.daily_cap`, `ai.fake_scenario`, `ai.inline_timeout`.

## Data (planned migration with F08/F18)
`ai_jobs`: id, photo_id, status (queued/running/done/failed), attempts, run_after, created_at.
`ai_checks`: id, photo_id, precheck_id, provider, model, prompt_version, verdict, slot_match,
issues (JSON), observed (JSON), contradictions (JSON), confidence, latency_ms, raw (JSON, nullable),
staff_flag_wrong, created_at.

## Files touched
`app/ai/*` `scripts/ai_worker.php` `public/api/ai_check.php` `public/assets/check.js`
`public/precheck.php` (staff view) `app/prechecks.php` (rule 3 + summary) `app/options.php`
(`ai_verdict`, issue labels/tips) `config.sample.php` (`ai.*`) `db/migrations/004_ai_checks.sql`
`tests/fixtures/ai_fake_map.json` `docs/decisions/ADR-0007-ai-provider.md`

## Plan → Tasks
This build is **fake provider only**; the real adapter waits for the ADR-0007 choice.
1. Migration 004, `ai.*` config, verdict/issue labels.
2. Provider interface + factory, FakeProvider, prompt, fixture map.
3. `photo_check.php`: local quality check, jobs, caps, validation, verdict, summary.
4. Inline endpoint and `check.js` tile result.
5. Rule 3 in `prechecks.php`; outcome refreshed when late checks finish.
6. Cron worker.
7. Staff view with "AI wrong"; agreement query for F11.
8. ADR-0007 (open), verify.

Build notes: a photo is checked before the pre-check exists, so `ai_jobs`/`ai_checks` are keyed by
the photo's random file name (`file_key`) and linked to `photo_id`/`precheck_id` on send.
One `ai_checks` row per provider call; local rejections are stored with provider `local`.

## Test
1. Fake `all_ok`: complete a pre-check with good photos → each photo ✓ → outcome REMOTE OK (if rules pass).
2. Upload a black image → "too dark, retake" tip, no AI call logged.
3. Fake `contradiction`: window photo shows `fixed_glass` doubt → VISIT — information insufficient, reason listed.
4. Fake `error` → STAFF REVIEW; page and worker keep working.
5. Run `php scripts/ai_worker.php` twice at once → second exits (lock).
6. Set `ai.daily_cap = 2`, upload 3 photos → third waits in queue.
7. Staff taps "AI wrong" → counted in the agreement metric.

## Rollback
`ai.provider = fake` (or `off`: skip rule 3 → STAFF REVIEW). Revert commits; tables are additive.
