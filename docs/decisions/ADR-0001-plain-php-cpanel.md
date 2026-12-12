# ADR-0001 Plain PHP + MySQL on cPanel, no framework
Status: Accepted · 2026-12-12

**Context.** Hosting is existing cPanel shared hosting at thefinalleap.top. Client wants a simple
system. Owner maintains it with AI help on a tight token budget.

**Decision.** Plain PHP 8.1+, PDO/MySQL, vanilla JS. No Laravel/Symfony, no SPA, no build step.

**Why.** Deploys by copying files; no Composer/Node needed on the server; small codebase = fewer tokens
for AI to read; any PHP developer can maintain it.

**Trade-offs.** We write small helpers ourselves (CSRF, auth). Acceptable at this size.
Revisit if the app passes ~40 pages or needs an API for a mobile app.
