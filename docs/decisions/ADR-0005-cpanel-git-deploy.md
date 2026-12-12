# ADR-0005 Deploy with cPanel Git Version Control + .cpanel.yml
Status: Accepted · 2026-12-12

**Decision.** cPanel » Git Version Control clones this (private) repo using an SSH deploy key. "Update
from Remote" then "Deploy HEAD Commit" runs `.cpanel.yml`, which copies code into `~/ycab/`. The
subdomain's document root is `~/ycab/public`. `config.php` and `storage/` are created once by hand
and never overwritten.

**Why.** Built into cPanel, no FTP passwords in GitHub, deploy is a deliberate button press
(nothing reaches production by accident), easy rollback (deploy an older commit).

**Alternative.** GitHub Action FTP deploy — use if the host lacks cPanel Git or SSH keys.
