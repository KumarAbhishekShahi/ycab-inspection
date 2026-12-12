# Architecture overview

```mermaid
flowchart LR
  E[Engineer phone browser] -->|HTTPS| P[public/*.php]
  P --> A[app/ logic + lib]
  A --> DB[(MySQL)]
  A --> S[storage/ photos + pdf<br/>outside web root]
  A -->|Dompdf| PDF[PDF]
  P -->|wa.me link| W[WhatsApp]
  C[Customer] -->|signed expiring link| R[public/r.php]
  H[HNI / their staff] -->|no login, F08| K[public/check.php]
  K --> A
```

## Folders
```
app/            PHP logic (never web-accessible)
  bootstrap.php   loads config, session, helpers — include first in every page
  options.php     ALL dropdown values + materials catalog (single source of truth)
  lib/            db.php, helpers.php (e(), csrf, redirect), auth.php, audit.php, images.php …
  views/          layout.php, report_template.php
public/         web root (cPanel subdomain document root points here)
  index.php  health.php  login.php  inspection.php  preview.php  photo.php  r.php …
  api/          small JSON endpoints (geocode, pincode, photo_upload)
  assets/       css, js, brand/logo
db/migrations/  001_init.sql, 002_… (applied in order by scripts/migrate.php)
scripts/        CLI: migrate.php, create_user.php
storage/        uploaded photos + generated PDFs (gitignored; on prod lives OUTSIDE web root)
docs/           specs and context (see docs/INDEX.md)
```

## Request flow
`public/x.php` → `require __DIR__.'/../app/bootstrap.php'` → `require_login()` → validate input →
`app/*.php` functions → PDO → render `app/views/*` with `e()`.

## Production layout on cPanel (ADR-0005)
```
/home/<cpuser>/repositories/ycab-inspection   ← cPanel Git clone (deploy source)
/home/<cpuser>/ycab/                          ← app root (copied by .cpanel.yml)
    app/ db/ scripts/ vendor/ public/
    config.php                                ← created once by hand, never in git
    storage/                                  ← created once, never overwritten
subdomain inspect.thefinalleap.top → document root /home/<cpuser>/ycab/public
```
