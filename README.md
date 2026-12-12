# YCAB Inspection

Mobile web app for **YOGa Clean Air** site inspections: an engineer fills a structured form on their
phone at the customer's site → a branded **Inspection Report – YOGa Clean Air Bubble (Y-CAB)** PDF is
generated → the inspection is tracked through to installation.

Plain **PHP 8.1+ / MySQL**, no framework, hosted on **cPanel shared hosting at thefinalleap.top**.
Built **spec-first** and set up so AI assistants (Claude Code / claude.ai) use as few tokens as possible.

> Status: **Phase 0 (foundation) done.** Phase 1 features F01–F06 are specified and ready to build.
> Current state and next step are always in [`docs/STATE.md`](docs/STATE.md).

---

## Contents
1. [What's in this repo](#1-whats-in-this-repo)
2. [How we work: spec-driven development](#2-how-we-work-spec-driven-development)
3. [Run it locally](#3-run-it-locally)
4. [Test locally before every deploy](#4-test-locally-before-every-deploy)
5. [First-time production setup on thefinalleap.top (cPanel)](#5-first-time-production-setup-on-thefinalleaptop-cpanel)
6. [Everyday deploy, and rollback](#6-everyday-deploy-and-rollback)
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
  product/                    context.md (business + evidence from 21 reports),
                              options-evaluation.md (visit vs customer uploads, pilot plan),
                              roadmap.md (F00–F17, quick wins first, with the "why")
  specs/                      constitution.md (rules), templates, features/F00–F06
  architecture/               overview, data model, security checklist
  decisions/                  ADR-0001…0005
  testing/test-plan.md        Manual test checklist
  prompts/consultant-prompt.md  Full prompt for other AI tools (large; not for routine use)
app/                          PHP logic — bootstrap.php, options.php (ALL dropdowns), lib/
public/                       Web root — index.php, health.php, .htaccess
db/migrations/                001_init.sql (+ future 002_…)
scripts/                      migrate.php, create_user.php (CLI only)
storage/                      Uploads/PDFs/logs — gitignored; outside web root on production
docker/, docker-compose.yml   Local environment (PHP 8.2 + MariaDB 10.6 + phpMyAdmin)
.cpanel.yml                   Deploy tasks run by cPanel Git Version Control
.github/workflows/ci.yml      Lint + migrations + user-script check on every push
```

### Roadmap at a glance (details and reasons: `docs/product/roadmap.md`)
| Phase | Features | Why first |
|---|---|---|
| 0 ✅ | F00 Foundation | Everything needs it; checks hosting limits early |
| 1 | F01 form · F02 auto address/PIN · F03 materials checklist · F04 photos · F05 PDF + share · F06 login/list | Fixes the problems seen in all 21 reports, on the visit that already happens; no change for customers |
| 2 | F07 status tracking · F08 customer pre-survey link · F09 photo annotation · F10 stores job card · F11 KPIs | Tracking + the "hybrid" option (customer photos before ONE right-first-time visit) |
| 3 | F12–F17 offline, WhatsApp API, quote draft, sizing, AMC, site library | Only after Phases 1–2 prove value |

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
| Change the database | New file `db/migrations/002_<what>.sql`. Never edit `001_init.sql` once applied |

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
4. **Security spot-checks:** `/health.php` without key → 404; logged-out access to any page → login
   (after F06); `/app/options.php` and `/storage/` not reachable (on Docker: 403/404).
5. **Push the branch** → GitHub Actions must be green → merge PR into `main`.

---

## 5. First-time production setup on thefinalleap.top (cPanel)

> The Academy site already runs on this hosting. Use a **separate subdomain, folder and database**;
> don't touch the Academy's folders or database.

Paths below use `<cpuser>` = your cPanel username.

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
6. Open `https://inspect.thefinalleap.top` → placeholder page loads over HTTPS.
7. cPanel → **Backup** (or JetBackup): make sure daily backups include `~/ycab/storage` and the database.

---

## 6. Everyday deploy, and rollback

**Deploy** (after the PR is merged to `main` and CI is green):
1. cPanel → Git Version Control → `ycab-inspection` → **Manage → Pull or Deploy**
2. **Update from Remote**, then **Deploy HEAD Commit**
3. If the change has a new migration: `cd ~/ycab && php scripts/migrate.php` (or the cron trick)
4. Run the **smoke test** in `docs/testing/test-plan.md` (health page + the changed feature).

**Rollback:** on your computer `git revert <bad-commit>` → push → merge → deploy again.
(Migrations don't roll back automatically. If one must be undone, write a new `00N_revert_….sql`.)

**Note:** `.cpanel.yml` copies files but does not delete removed ones. If a PR deletes or renames a
file in `public/`, delete the old copy from `~/ycab/public/` with cPanel File Manager.

---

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
| "Missing config.php" | `cp config.sample.php config.php` and edit (§3 / §5.4) |
| Health: Database connection FAIL | Wrong db host/name/user/pass. On cPanel host is usually `localhost`, names have the `<cpuser>_` prefix |
| Health: Migrations applied FAIL | Run `php scripts/migrate.php` |
| Health: Storage writable FAIL | `mkdir -p ~/ycab/storage/{photos,pdf,logs} && chmod 750 ~/ycab/storage` |
| 500 error after deploy | cPanel → Errors, or `~/ycab/storage/logs/php-error.log`; check PHP version ≥ 8.1 |
| Deploy button greyed out | The repo has uncommitted changes on the server, or `.cpanel.yml` is missing. Never edit files in `~/repositories/…` by hand |
| `Permission denied (publickey)` on clone | Deploy key not added on GitHub, or `~/.ssh/config` doesn't point to it (§5.3) |
| Uploads fail on production only | Raise limits in MultiPHP INI Editor (§5.1); compare with the health page |
| Docker: port 8090 in use | Change `"8090:80"` in `docker-compose.yml` |
| CI fails on migrations | Your new SQL has an error; run it locally first (§4) |
