# YCAB Inspection

Mobile web app for **YOGa Clean Air** site inspections: an engineer fills a structured form on their
phone at the customer's site → a branded **Inspection Report – YOGa Clean Air Bubble (Y-CAB)** PDF is
generated → the inspection is tracked through to installation.

Plain **PHP 8.1+ / MySQL**, no framework, hosted on **cPanel shared hosting at thefinalleap.top**.
Built **spec-first** and set up so AI assistants (Claude Code / claude.ai) use as few tokens as possible.

> Status (13 Dec 2026): inspection form, PDF, login, customer self-survey and the design refresh
> (slice A) are built; **not yet live-verified or tested on a real phone**. Details:
> [What the app does](#what-the-app-does) and [`docs/STATE.md`](docs/STATE.md).

---

## What the app does

**Staff** (roles: admin, engineer, office; log in at `/login.php`)
- Mobile inspection form with drafts, auto address/PIN, materials checklist and photos.
- Branded PDF report: preview, confirm, versioned download, expiring WhatsApp share link.
- Searchable inspections list with counters and filter; pre-check review and conversion to a draft inspection.
- Admin user management (`/admin/users.php`) and design style guide (`/styleguide.php`).

**Customers** (no login, at `/check` or a single-use `/check/<token>` link)
- Step-by-step self-survey (up to 10 rooms, guided photos, consent), or "I prefer a physical inspection".
- Outcome: Visit, Staff review or Remote OK. An AI photo check flags small, dark or blurry photos.

> ⚠️ The AI check has only a **fake** provider, which approves any sharp, bright photo. Set
> `ai.provider => 'off'` in production until a real provider is chosen (ADR-0007).

### Features

| ID | Feature | Status |
|---|---|---|
| F00 | Skeleton, health check, migrations, deploy, CI | Done |
| F01 | Mobile inspection form | Done |
| F02 | Auto address + PIN | Done |
| F03 | Installation requirements + materials | Done |
| F04 | Photos (3 categories, resize, captions) | Done |
| F05 | PDF report + share | Built; needs the client logo |
| F06 | Login, roles, inspections list | Done |
| F08 | Public pre-check / remote self-survey | Built; timed test and real email pending |
| F18 | AI photo check | Fake provider only; real adapter and F11 metric pending |
| F19 | UI/UX refresh and design system | Slice A of 3 built |
| F07, F09–F17 | Status tracking, annotation, job card, KPIs, later phases | Not started |

### Change requests

| CR | Summary | Status |
|---|---|---|
| [CR-0001](docs/specs/changes/CR-0001-public-precheck-link.md) | Public pre-check link + visit triage | Approved, built; amended by CR-0002 |
| [CR-0002](docs/specs/changes/CR-0002-remote-self-survey-and-ai-photo-check.md) | Remote self-survey + AI photo check | Approved; built with the fake provider |
| [CR-0003](docs/specs/changes/CR-0003-ui-ux-design-refresh.md) | UI/UX design refresh | Approved; slice A built |

History: [`CHANGELOG.md`](CHANGELOG.md). Priorities and reasons: [`docs/product/roadmap.md`](docs/product/roadmap.md).

---

## Contents
1. [What's in this repo](#1-whats-in-this-repo)
2. [How we work: spec-driven development](#2-how-we-work-spec-driven-development)
3. [Run it locally](#3-run-it-locally)
4. [Test locally before every deploy](#4-test-locally-before-every-deploy)
5. [Production setup on cPanel](#5-production-setup-on-cpanel)
6. [Everyday deploy, and rollback](#6-everyday-deploy-and-rollback)
6a. [AI-SDLC: roles, rules, tests, compliance](#6a-ai-sdlc-roles-rules-tests-compliance)
7. [Working with Claude on a small token budget](#7-working-with-claude-on-a-small-token-budget)
8. [graphify (optional, when the code grows)](#8-graphify-optional-when-the-code-grows)
9. [Data privacy rules](#9-data-privacy-rules)
10. [Troubleshooting](#10-troubleshooting)

---

## 1. What's in this repo

```
CLAUDE.md                     Always-loaded AI rules (short on purpose)
.claude/
  skills/ycab-engineer/       Spec-driven workflow skill for Claude
  commands/                   /feature /cr /verify /handoff slash commands
  settings.json               Stops the AI from reading vendor/, storage/, PDFs, config.php
docs/
  STATE.md                    ← START HERE: where we are, what's next, open questions
  INDEX.md                    Which doc answers which question
  product/                    context.md, options-evaluation.md, roadmap.md
  specs/                      constitution.md (rules), templates, features/F00–F19, changes/CR-*
  design/design-system.md     Colours, components, rules (F19)
  architecture/               overview, data model, security checklist
  decisions/                  ADR-0001…0007
  testing/test-plan.md        Manual test checklist
  prompts/consultant-prompt.md  Full prompt for other AI tools (large; not for routine use)
app/                          PHP logic — bootstrap.php, options.php (ALL dropdowns), lib/, views/, ai/
public/                       Web root — pages, api/, admin/, assets/ (css tokens, js, icons), .htaccess
db/migrations/                001_init, 002_prechecks, 003_selfsurvey, 004_ai_checks
scripts/                      migrate.php, create_user.php, ai_worker.php (CLI only)
vendor/                       Dompdf, committed (ADR-0002); no Composer needed on the server
storage/                      Uploads/PDFs/logs — gitignored; outside web root on production
docker/, docker-compose.yml   Local environment (PHP 8.2 + MariaDB 10.6 + phpMyAdmin)
.cpanel.yml                   Deploy tasks run by cPanel Git Version Control
.github/workflows/ci.yml      Lint + migrations + user-script check on every push
```

---

## 2. How we work: spec-driven development

**No code without an approved spec.** This keeps changes small, reviewable and cheap for AI.

```
idea ──► CR (change request) ──► approved ──► spec updated ──► build ──► verify ACs ──► STATE/CHANGELOG ──► PR ──► deploy
```

| You want to… | Do this |
|---|---|
| Build the next feature | Set the spec's `Status: Approved`, then in Claude Code: `/feature F01` |
| Change something / new idea | `/cr <what you want>` → review `docs/specs/changes/CR-NNNN-*.md` → set `Status: Approved` → `/feature` or ask Claude to implement CR-NNNN |
| Check a feature | `/verify F01` → one PASS/FAIL line per acceptance criterion |
| End a session | `/handoff` → updates `docs/STATE.md` → commit → `/clear` |
| Change a dropdown value | Edit `app/options.php` only (codes stay; labels can change). Small CR if it changes meaning |
| Change the database | New file `db/migrations/005_<what>.sql`. Never edit an applied one |

**Branches:** `main` = what's live. Work on `feature/F01-form` or `cr/0001-slug`, open a PR, let CI pass,
merge, then deploy (§6). Commit messages: `F01: …` or `CR-0001: …`.

---

## 3. Run it locally

### Option A — Docker (recommended; same on Windows, Mac and Linux)
Prerequisites: [Docker Desktop](https://www.docker.com/products/docker-desktop/) and Git.

```bash
git clone git@github.com:KumarAbhishekShahi/ycab-inspection.git
cd ycab-inspection
cp config.sample.php config.php          # Windows PowerShell: copy config.sample.php config.php
docker compose up -d --build             # first run downloads images (a few minutes)
docker compose exec app php scripts/migrate.php
docker compose exec app php scripts/create_user.php --name="Your Name" --email=you@example.com --role=admin
```

| Open | URL |
|---|---|
| App | http://localhost:8090 |
| Health check | http://localhost:8090/health.php?key=local-health-key |
| phpMyAdmin (user `ycab` / pass `ycab`) | http://localhost:8081 |

Stop: `docker compose down` (data kept) · Reset DB: `docker compose down -v` then migrate again.

> The Docker image uses the same limits as typical cPanel (upload 8 MB, post 10 MB, 60 s), so upload
> and PDF problems show up locally first.

### Option B — XAMPP / local PHP (no Docker)
1. Install PHP 8.1+ with `pdo_mysql`, `gd`, `mbstring`, `fileinfo` (XAMPP includes them) and MySQL/MariaDB.
2. Create database `ycab` and user `ycab`/`ycab` (phpMyAdmin → User accounts).
3. `cp config.sample.php config.php`, then set `'host' => '127.0.0.1'`.
4. `php scripts/migrate.php`
5. `php scripts/create_user.php --name="Your Name" --email=you@example.com --role=admin`
6. `php -S localhost:8090 -t public` → http://localhost:8090

(`.htaccess` rules don't apply with `php -S`; test those on Docker or staging.)

### Test on your phone
Phone and laptop on the same Wi-Fi → open `http://<laptop-LAN-IP>:8090`. Location (F02) and the
camera need **HTTPS** on phones; for those features test on the production/staging subdomain, or use
Chrome DevTools → *Sensors* to fake a location on the laptop.

---

## 4. Test locally before every deploy

Use **fake data only** (e.g. "Test Client", 9999999999, PIN 122002).

1. **CI-equivalent checks**
   ```bash
   docker compose exec app sh -c "find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l | grep -v 'No syntax errors' || true"
   docker compose exec app php scripts/migrate.php     # must say "Nothing to apply" or apply only your new file
   ```
2. **Health:** http://localhost:8090/health.php?key=local-health-key → "All checks passed".
3. **Feature tests:** walk the "Test" section of the spec you changed, plus the smoke list in
   `docs/testing/test-plan.md`. Use Chrome DevTools device mode (iPhone SE, 375 px).
4. **Security spot-checks:** `/health.php` without key → 404; logged-out access to any page → login; `/app/options.php` and `/storage/` not reachable (on Docker: 403/404).
5. **Push the branch** → GitHub Actions must be green → merge PR into `main`.

---

## 5. Production setup on cPanel

> The Academy site already runs on this hosting. Use a **separate subdomain, folder and database**;
> don't touch the Academy's folders or database.

There are two layouts. **Use one per server; don't mix them.**

| | A. Flat zip upload | B. Git deploy (§5.1–5.4) |
|---|---|---|
| Document root | the app folder itself (`index.php` at top) | `<app>/public` |
| Code protection | `.htaccess` deny rules | code is outside the web root (safer) |
| Needs | File Manager, phpMyAdmin, Cron Jobs | SSH key and preferably Terminal |
| Used for | `yca.thefinalleap.top` | not set up yet |

### A. Flat zip upload (no Terminal needed)
The zip holds the contents of `public/` at the top, plus `app/`, `db/`, `scripts/`, `vendor/` with
`Require all denied`, and paths adjusted (`__DIR__ . '/../app/…'` → `__DIR__ . '/app/…'`). It is built
into `dist/` (gitignored). **The build script is not in this repo yet.** Zip entries must carry Unix
permissions (files 0644, folders 0755), or Apache answers 403.

1. Create the subdomain with document root `yca`; run **AutoSSL**; set PHP ≥ 8.1 and the limits in §5.1.
2. Create `yca_storage` in your home folder, **outside** the web root.
3. Upload the zip into `yca`, extract, and check that `yca/.htaccess` exists (Show Hidden Files).
4. Create the database and user, and **add the user to the database** with ALL PRIVILEGES.
5. Rename `config.production.php` to `config.php` and set the db name, user, password and
   `'storage_path' => dirname(__DIR__) . '/yca_storage'` (use `dirname(__DIR__, 2)` if `yca` is inside
   `public_html`).
6. **Cron Jobs**: add an every-minute job, wait, check the log for `Done:`, then delete the job:
   ```bash
   /usr/local/bin/php /home/<cpuser>/yca/scripts/migrate.php >> /home/<cpuser>/yca_storage/setup.log 2>&1
   ```
   Do the same once with `scripts/create_user.php --name="…" --email=… --role=admin`; the log shows the
   temporary password. Then delete `setup.log`.
7. Open `/health.php?key=<health_key from config.php>`: every line must be OK.
8. These must return **Forbidden**: `/config.php`, `/app/bootstrap.php`, `/db/migrations/001_init.sql`,
   `/vendor/autoload.php`. Do not enter real data until they do.

**Update:** extract a newer zip over the same folder (`config.php` and storage are not in it), then run
the migrate cron once.

### B. Git deploy

### 5.1 Subdomain and PHP
1. cPanel → **Domains** (or Subdomains) → create `inspect.thefinalleap.top` [confirm the name].
   **Document root:** `/home/<cpuser>/ycab/public` (uncheck "share document root").
2. cPanel → **SSL/TLS Status** → run **AutoSSL** for the subdomain (HTTPS is required).
3. cPanel → **MultiPHP Manager** → set the subdomain to **PHP 8.1 or newer**.
4. cPanel → **MultiPHP INI Editor** → the subdomain: `upload_max_filesize 8M`, `post_max_size 10M`,
   `max_execution_time 60`, `memory_limit 256M`, `display_errors Off`.
5. cPanel → **Select PHP Version / PHP extensions** (if shown): enable `pdo_mysql`, `gd`, `mbstring`, `fileinfo`.

### 5.2 Database
cPanel → **MySQL® Databases**: create database `<cpuser>_ycab`, user `<cpuser>_ycab` with a strong
password, add the user to the database with **ALL PRIVILEGES**.

### 5.3 Connect cPanel to the private GitHub repo (read-only deploy key)
1. cPanel → **SSH Access → Manage SSH Keys → Generate a New Key** (name `github_ycab`, no passphrase,
   RSA 4096 or Ed25519) → **Manage → Authorize**. Then **View/Download** the *public* key.
2. GitHub → repo **Settings → Deploy keys → Add deploy key** → paste it, title "cPanel", leave
   *Allow write access* **unchecked**.
3. cPanel → **Terminal** (if available):
   ```bash
   ssh-keyscan github.com >> ~/.ssh/known_hosts
   cat >> ~/.ssh/config <<'EOF'
   Host github.com
     IdentityFile ~/.ssh/github_ycab
     IdentitiesOnly yes
   EOF
   chmod 600 ~/.ssh/config
   ssh -T git@github.com     # expect: "successfully authenticated … does not provide shell access"
   ```
   No Terminal? Ask the host to enable it, or use the FTP alternative in ADR-0005.

### 5.4 Clone and first deploy
1. cPanel → **Git™ Version Control → Create**:
   Clone URL `git@github.com:KumarAbhishekShahi/ycab-inspection.git`,
   Repository path `/home/<cpuser>/repositories/ycab-inspection`, name `ycab-inspection`.
2. **Manage → Pull or Deploy → Deploy HEAD Commit.** This runs `.cpanel.yml` and copies the app to
   `/home/<cpuser>/ycab/`.
3. Create the production config (once):
   ```bash
   cd ~/ycab && cp config.sample.php config.php && chmod 600 config.php
   nano config.php
   ```
   Set `app_env => 'production'`, `base_url => 'https://inspect.thefinalleap.top'`, db `host => 'localhost'`,
   your `<cpuser>_ycab` name/user/password, `storage_path => '/home/<cpuser>/ycab/storage'`, and a long random
   `health_key` (e.g. output of `php -r "echo bin2hex(random_bytes(24));"`).
   Also set `ai.provider => 'off'`, `precheck_notify_email`, `company_whatsapp`, `privacy_url` and `geocoder`.
4. Database tables and first admin:
   ```bash
   cd ~/ycab && php scripts/migrate.php
   php scripts/create_user.php --name="Admin Name" --email=admin@yogacleanair.com --role=admin
   ```
   No Terminal? cPanel → **Cron Jobs** → add a one-off job (every minute)
   `cd /home/<cpuser>/ycab && php scripts/migrate.php > storage/logs/migrate.log 2>&1`,
   wait one minute, check the log, **delete the cron job**.
   (If `php` isn't found in Terminal/cron, use the full path, e.g. `/usr/local/bin/php` or
   `/opt/cpanel/ea-php82/root/usr/bin/php`.)
5. Open `https://inspect.thefinalleap.top/health.php?key=<your health_key>` → all checks green.
   Note the PHP limits shown.
6. Open `https://inspect.thefinalleap.top` → the login page loads over HTTPS.
7. cPanel → **Backup** (or JetBackup): make sure daily backups include `~/ycab/storage` and the database.

---

## 6. Everyday deploy, and rollback

These steps are for the Git layout (B). For the zip layout see §5 A.

**Deploy** (after the PR is merged to `main` and CI is green):
1. cPanel → Git Version Control → `ycab-inspection` → **Manage → Pull or Deploy**
2. **Update from Remote**, then **Deploy HEAD Commit**
3. If the change has a new migration: `cd ~/ycab && php scripts/migrate.php` (or the cron trick)
4. Run the **smoke test** in `docs/testing/test-plan.md` (health page + the changed feature).

**Rollback:** on your computer `git revert <bad-commit>` → push → merge → deploy again.
If the AI check is on, add a cron every 3 minutes: `php <app>/scripts/ai_worker.php`.
(Migrations don't roll back automatically. If one must be undone, write a new `00N_revert_….sql`.)

**Note:** `.cpanel.yml` copies files but does not delete removed ones. If a PR deletes or renames a
file in `public/`, delete the old copy from `~/ycab/public/` with cPanel File Manager.

---

## 6a. AI-SDLC: roles, rules, tests, compliance

Full picture: [`docs/ai-sdlc.md`](docs/ai-sdlc.md). In short:

| Step | Command | Role (agent) |
|---|---|---|
| Write CR / spec | `/cr …`, `/spec Fxx` | product-owner (you approve) |
| Design tests | `/tests Fxx` | qa-engineer |
| Build | `/feature Fxx` | ycab-engineer |
| Run tests | `/tests Fxx run` + `php tests/run.php` | qa-engineer (you run manual cases) |
| Review | `/review` | code-reviewer + **control-owner** (GO / NO-GO) |
| Release | `/release` | release-manager (you deploy) |
| Monthly | `/audit` | control-owner |

- **Rules** with IDs: `docs/rules/` (PHP, security, DPDP privacy, UI/UX, testing, git/release, AI use,
  India compliance). **Compliance records**: `docs/compliance/` (controls, risks, incident response, licences, reviews).
- **Tests**: one file per feature in `docs/testing/features/`, coverage in `docs/testing/traceability.md`,
  automated unit tests in `tests/unit/` (`php tests/run.php`, also in CI).
- **Install the git hooks once per clone** (block secrets/PDFs/bad commit messages):
  ```bash
  git config core.hooksPath scripts/hooks
  ```
- **GitHub settings (once):** Settings → Branches → protect `main`: require PR, require status checks
  (CI), require review from code owners.

## 7. Working with Claude on a small token budget

The repo is laid out so an AI reads **~2–5 small files per task instead of the whole project.**

**In Claude Code** (recommended for building):
1. `cd ycab-inspection && claude`. `CLAUDE.md` loads automatically, and the skill and commands are picked up.
2. One task per session: `/feature F01`, or `/cr …`, or a bug fix.
3. Finish with `/handoff` → commit → `/clear` (fresh context = no paying for old history).
4. Plan in plan mode (Shift+Tab) before big changes; approve, then build.
5. If your plan lets you choose models, use a smaller or cheaper model for routine edits and tests,
   and a stronger model only for planning or tricky bugs.

**In a claude.ai chat** (no repo access): attach only `docs/STATE.md` + the one spec you're working on
(+ the 1–3 files it lists). Paste back only the diff/new files Claude gives you.

**Why this saves tokens:**
| Technique | Where |
|---|---|
| Tiny always-loaded rules | `CLAUDE.md` (<60 lines) |
| One small "where are we" file instead of re-exploring | `docs/STATE.md` |
| Routing table so the AI opens 1 doc, not 10 | `docs/INDEX.md` |
| Specs list **Files touched** → no repo-wide searching | `docs/specs/features/*` |
| Specs only for the next phase | roadmap Phase 2–3 are one-liners until picked up |
| Big/binary files blocked from reading | `.claude/settings.json` |
| Fixed, short output formats | `/verify`, `/handoff` commands |
| Single source for dropdowns/materials | `app/options.php` |
| Decisions written once | `docs/decisions/ADR-*` (no re-debating) |
| Structure map for larger code | graphify (§8) |

**Optional — use the skill in claude.ai:** zip the folder `.claude/skills/ycab-engineer/` and upload it
under claude.ai → Settings → Capabilities → Skills (if your plan allows), so chats follow the same workflow.

---

## 8. graphify (optional, when the code grows)

[graphify](https://github.com/Graphify-Labs/graphify) builds a knowledge graph of the repo
(`graphify-out/GRAPH_REPORT.md` + `graph.json`). The AI then reads the short report instead of
grepping many files. Savings grow with project size: on a small repo like this one today, it mostly
adds structure, not savings. **Turn it on after Phase 1** (≈40+ files).

```bash
pipx install graphifyy        # or: pip install graphifyy   (needs Python 3.10+)
graphify install              # registers the /graphify skill with Claude Code
# inside Claude Code, at the repo root:
/graphify .
graphify claude install       # optional: hook so Claude checks the graph before Glob/Grep
```
- Commit `graphify-out/GRAPH_REPORT.md` and `graph.json` so every session reuses them; `graphify-out/cache/` is gitignored.
- Re-run only after big changes (end of a phase). Building the graph itself costs tokens.
- `graphify claude install` adds a section to `CLAUDE.md`. Keep that file under ~60 lines.
- Check the graphify README for current commands; the tool changes often.

---

## 9. Data privacy rules

Inspection data is personal data of high-net-worth customers (addresses, phone numbers, photos of homes).
- **Never commit** real reports, photos, exports or DB dumps. `.gitignore` blocks `*.pdf`, `storage/`, `/private/`, `/samples/`.
- Never paste real customer data into AI chats, GitHub issues or screenshots. Use fake data.
- Keep the repo **private**. Only the deploy key (read-only) on the server; no passwords in GitHub.
- Uploads live outside the web root and are served only after a login check (F04/F05).
- Follow `docs/architecture/security.md` for every feature (DPDP Act 2023 items included).

---

## 10. Troubleshooting

| Symptom | Fix |
|---|---|
| "Missing config.php" | `cp config.sample.php config.php` and edit (§3 / §5) |
| Health: Database connection FAIL | Wrong db host/name/user/pass. On cPanel host is usually `localhost`, names have the `<cpuser>_` prefix |
| Health: Migrations applied FAIL | Run `php scripts/migrate.php` |
| Health: Storage writable FAIL | Check `storage_path` in `config.php` is a real folder, not a placeholder, and is writable |
| 403 "unable to read htaccess file" | Folders must be 755 and files 644 |
| 500 on login, login page itself loads | Database settings in `config.php` are wrong; open the health page |
| 500 error otherwise | cPanel → Errors, or `<storage_path>/logs/php-error.log`; check PHP version ≥ 8.1 |
| Deploy button greyed out | The repo has uncommitted changes on the server, or `.cpanel.yml` is missing. Never edit files in `~/repositories/…` by hand |
| `Permission denied (publickey)` on clone | Deploy key not added on GitHub, or `~/.ssh/config` doesn't point to it (§5.3) |
| Uploads fail on production only | Raise limits in MultiPHP INI Editor (§5.1); compare with the health page |
| Docker: port 8090 in use | Change `"8090:80"` in `docker-compose.yml` |
| CI fails on migrations | Your new SQL has an error; run it locally first (§4) |
