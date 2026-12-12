# ADR-0007: AI provider for the photo check

Status: Open — no real provider chosen (2026-12-12).

## Decision so far
- F18 ships with `FakeProvider` (default). No photo leaves the server.
- A real adapter is `app/ai/<name>_provider.php` implementing `AiProvider`, selected by `ai.provider`.

## To decide
Pick the first candidate whose terms allow this use for customer photos (Gemini, Groq, OpenRouter,
Cloudflare Workers AI), with JSON output and p95 < 8 s. Verify current free-tier limits and whether
data is used for training before sending any real photo.

## The adapter must
- throw `AiTimeout` on timeout, any other exception on failure;
- use cURL with the given timeout and TLS verification on, temperature 0;
- send only the image, `prompts/photo_check_v1.txt`, the slot and the answers;
- keep the key in `config.php` and never log it.
