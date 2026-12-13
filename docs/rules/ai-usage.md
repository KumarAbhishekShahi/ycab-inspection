# AI usage rules (AI-xx) — building with AI, and AI inside the product

## Building with AI assistants (Claude Code etc.)
- AI-01 ★ Humans approve: CRs/specs before code, diffs before commit, releases before deploy. AI never
  deploys to production or deletes data on its own.
- AI-02 ★ No real customer data, secrets or `config.php` in prompts, chats or AI-generated fixtures.
- AI-03 AI works from the spec: reads STATE → spec → files touched (CLAUDE.md token rules); out-of-spec
  behaviour is a CR, not a "while I'm here" change.
- AI-04 ★ AI output is reviewed like a junior developer's: `/review` (code-reviewer + control-owner)
  before merge; tests run, not assumed.
- AI-05 Verify facts AI states about laws, APIs, prices or limits against an official source; record the
  source in the ADR/spec.
- AI-06 Keep sessions small (one feature/CR), use `/handoff` + `/clear`; cheaper models for routine work.
- AI-07 Traceability: commit trailer shows AI assistance; spec/CR ID in the message.

## AI inside the product (F18 photo check and future AI features)
- AI-08 ★ AI advises, people decide: no customer-facing decision (quote, refusal) made by AI alone;
  rules + staff confirmation (CR-0002).
- AI-09 ★ Data minimisation to providers (PRV-06); provider terms (training use, retention, region)
  reviewed and recorded in an ADR before enabling.
- AI-10 Versioned prompts in `app/ai/prompts/`, temperature 0, strict JSON schema, output validated;
  invalid output → retry once → safe fallback.
- AI-11 Log provider, model, prompt version, latency, verdict; keep raw output ≤ 90 days.
- AI-12 Measure: AI vs staff agreement and false "remote OK" rate per provider; review monthly; disable
  (`ai.provider = fake/off`) if false remote-OK > 10%.
- AI-13 Fake provider stays available for tests and as kill-switch.
- AI-14 Tell customers that photos may be checked automatically (PRV-02).
