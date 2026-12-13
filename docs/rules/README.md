# Rules — what every change must follow

Each rule has an ID so reviews can cite it in one line ("FAIL SEC-04: …") instead of re-explaining.
Read only the file(s) relevant to the change. Rules change only through a CR.

| File | IDs | Read when | Owner role |
|---|---|---|---|
| `php-coding.md` | PHP-01… | Writing/reviewing any PHP | code-reviewer |
| `security.md` | SEC-01… | Any input, output, auth, upload, file, URL, config | code-reviewer, control-owner |
| `data-privacy.md` | PRV-01… | Anything touching personal data, photos, consent, AI providers, logs | control-owner |
| `ui-ux.md` | UX-01… | Any screen, CSS, JS, copy, PDF | ux-designer |
| `testing.md` | TST-01… | Every feature/bug/CR | qa-engineer |
| `git-release.md` | GIT-01…, REL-01… | Commits, PRs, deploys | release-manager |
| `ai-usage.md` | AI-01… | Using AI to build, or AI features (F18) | control-owner |
| `compliance-india.md` | CMP-01… | Messaging, logs, incidents, licences, records | control-owner |

Severity in reviews: **Blocker** (must fix before merge) · **Major** (fix before release) · **Minor** (log it).
Rules marked ★ are Blockers whenever violated.
