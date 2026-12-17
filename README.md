# QUENDORA — multi-school management system (PHP + MySQL)

Read **DEPLOY.md** first. It has the step-by-step server setup. **FINDINGS_STATUS.md** says what was fixed from the audit and what is still open.

- `index.html`, `*.html` — public website; `app.php` — the school app; `admin.html` — platform console.
- `api.php` + `api/` + `includes/` — the server code (never opened directly by visitors).
- `tools/install.php` — installer and health check; `tools/backup.php` — daily backup job (cron).
- `database/schema.php` — the one place where the tables are defined (`database/install.sql` is generated from it).
- `tests/` — automated tests (not needed on the live server; see DEPLOY.md, section "Running the tests").
