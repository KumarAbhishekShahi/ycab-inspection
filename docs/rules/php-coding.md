# PHP coding rules (PHP-xx)

- PHP-01 ★ `declare(strict_types=1);` at the top of every PHP file; target PHP 8.1 (no 8.2+ only syntax).
- PHP-02 ★ Every page/script starts with `require __DIR__ . '/../app/bootstrap.php';` — no ad-hoc config or DB code.
- PHP-03 ★ Database only via `db()` + prepared statements with bound values. No variables inside SQL strings
  (identifiers from a fixed whitelist only).
- PHP-04 Business logic in `app/*.php` functions; `public/*.php` only reads input, calls logic, renders view.
- PHP-05 Small pure functions with typed params/returns; no globals except `config()`; no classes unless a
  real interface is needed (e.g. AI providers).
- PHP-06 ★ Validate every input server-side (type, length, format, allowed codes from `app/options.php`),
  even if JS validates too. Normalise (trim, phone digits) before validating.
- PHP-07 Errors: catch at the page boundary, log with context (no personal data), show a friendly message.
  Never `@` to hide errors except on known-noisy calls (with a comment).
- PHP-08 Transactions for multi-table writes (inspection + materials + status history).
- PHP-09 No `exec`, `shell_exec`, `system`, `passthru`, `eval`, `unserialize` on user data, `extract`.
- PHP-10 Dates: store `DATETIME` in IST via `date()`; format only with `fmt_datetime()`.
- PHP-11 Money/quantities: `DECIMAL` in DB, never float maths for money.
- PHP-12 Naming: `snake_case` functions prefixed by module (`inspections_save`, `precheck_suggest`);
  files lowercase; constants UPPER_CASE.
- PHP-13 No dead code, commented-out blocks or `var_dump`/`print_r` in commits.
- PHP-14 Libraries: only via Composer, committed in `vendor/` (ADR-0002), licence checked (CMP-08).
- PHP-15 Shared hosting: each request < 20 s, memory < 128 MB; long work → cron worker in `scripts/`
  with a lock file and time budget.
- PHP-16 Keep functions ≤ 60 lines and files ≤ 400 lines; split when larger.
- PHP-17 Every new logic function with branching gets a unit test in `tests/unit/` (TST-04).
