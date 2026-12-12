# F00 — Foundation

Status: Done · Phase: 0 · Effort: 1 d

## Why
Every feature needs a working app shell, database, local environment and deploy path. Checking
hosting limits (upload size, PHP extensions) now avoids surprises in F04/F05.

## Scope
- In: folder skeleton, config loading, PDO helper, CSRF/escape helpers, `app/options.php`,
  migration runner + `001_init.sql`, user-creation CLI, `public/health.php`, Docker local env,
  `.cpanel.yml`, CI lint.
- Out: any user-facing screen beyond a placeholder home page.

## Acceptance criteria
- AC-1 `docker compose up -d` then `php scripts/migrate.php` (inside container) creates all tables.
- AC-2 `/health.php?key=<health_key>` shows PHP version, extensions (pdo_mysql, gd, mbstring),
  DB OK, storage writable, upload limits; wrong/no key → 404.
- AC-3 `php scripts/create_user.php` creates an admin with a hashed password.
- AC-4 CI runs `php -l` on every PHP file and passes.
- AC-5 Deploy via cPanel Git copies code to the app folder without overwriting `config.php` or `storage/`.

## Files touched
`app/bootstrap.php` `app/lib/*.php` `app/options.php` `public/index.php` `public/health.php`
`public/.htaccess` `config.sample.php` `db/migrations/001_init.sql` `scripts/*.php`
`docker-compose.yml` `docker/Dockerfile` `.cpanel.yml` `.github/workflows/ci.yml`
