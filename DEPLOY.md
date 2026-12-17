# QUENDORA — putting it on the server

(To try it on your own computer with XAMPP first, read LOCAL-XAMPP.md.)

Follow the steps in order. Total time: about 30 minutes. Read **section 8 first**: it lists what has NOT been proven yet.

## 1. What the server needs
- PHP 7.2 or newer (8.1+ recommended) with the extensions `pdo_mysql`, `mbstring`, `json`, `openssl`; MySQL 5.6+ or MariaDB 10.1+.
- HTTPS with a real certificate (e.g. Let's Encrypt). The app refuses plain http in production.
- Apache (uses the supplied `.htaccess`; needs `mod_rewrite` and `mod_headers`, `AllowOverride All`) **or** nginx (use `nginx.conf.example`).
- Shell (SSH) access once, to run the installer (Hostinger without SSH: see HOSTINGER-SETUP-NO-SSH.md).

## 2. Create an EMPTY database and a limited database user
In MySQL (change the password!). Do **not** use `root`; the app refuses to start with it.
```sql
CREATE DATABASE educore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'educore'@'localhost' IDENTIFIED BY 'a-long-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES ON educore.* TO 'educore'@'localhost';
```
**After the installer has run, take the extra rights away** (the running app only needs the first four):
```sql
REVOKE CREATE, ALTER, INDEX, DROP, REFERENCES ON educore.* FROM 'educore'@'localhost';
```
(Before the revoke, `--check` shows a WARN that the database user is too powerful; that is expected.)

## 3. Upload
Upload the folder contents to the web root (e.g. `/var/www/educore`). Keep the folder structure. Folders `includes`, `api`, `tools`, `tests`, `database`, `backup` are blocked from the web by `.htaccess` / nginx rules, but the safest place for secrets and backups is outside the web root (next step).

## 4. Run the installer (once)
```
cd /var/www/educore
php tools/install.php
```
It asks for the database host, name, user and password, then:
- writes the private settings file **outside the web root** (`../educore-secrets.php`, permission 0600) with a freshly generated secret key;
- creates all tables and the starter website content;
- prints the **platform console password ONCE**. Write it down now. It is stored only as a hash; it cannot be shown again.

Non-interactive: `php tools/install.php --db-host=localhost --db-name=educore --db-user=educore --db-pass=... --config=/home/you/educore-secrets.php --backup-dir=/home/you/educore-backups`

The old console password from the earlier package must be treated as **known to others**: it no longer works in this version, never reuse it anywhere.

Never copy the secrets file into the web folder and never put it in a ZIP you share. If APP_SECRET is lost, all passwords stop working (they can be reset from the console).

## 5. Check
```
php tools/install.php --check
```
It checks the PHP extensions, the secrets/configuration (no root database user, backup folder outside the web root), HTTPS enforcement, the database tables and schema version, the database user's rights, and the backup folder. Every line must be OK; fix anything marked FAIL, and read every WARN, before going on.

## 6. Daily backups (cron)
```
15 2 * * *  php /var/www/educore/tools/backup.php
```
Writes one JSON file per school and a compressed database dump to the backup folder, keeps old ones (daily files 60 days, then one per month; yearly copies are kept 15 years) and exits with an error if something failed. **Copy the backup folder to another machine or storage regularly** — backups on the same disk are lost together with the disk.
Deleting a school writes a final snapshot file into the backup folder; delete that file by hand if the school asks for complete erasure.

## 7. After the first start
1. Open `https://your-domain/admin.html`, log in with the console password, create or check a school.
2. Log in as the school owner on `index.html`. Add a student, take a fee, reload the page: the data must still be there.
3. Create a Teacher account; log in as the teacher on another browser: the teacher must NOT see Fees or Users pages and must not be able to change school settings.
4. In the school app: Users & Roles → "Student PINs" and "Generate for all parents" create the PINs that parents and students use. (Parents and students can no longer sign in with a phone number or date of birth.)
5. Run `php tools/backup.php` once by hand and look in the backup folder.

## Changing things later
- Settings come from environment variables `EDUCORE_<NAME>` or the secrets file (database login, SMS provider, SESSION_DAYS, price settings). Never edit `config.php` for secrets.
- Updating the program: upload the new files over the old ones (keep the secrets file and backups outside the web folder). If a new version changes the tables the app answers "503 update needed" until `php tools/install.php` has been run again.

## Running the tests (optional, on a development machine — not needed on the server)
`php tests/test_docmerge.php`, `php tests/test_api.php`, `node tests/test_sync.js > /tmp/c.json && php tests/test_sync.php /tmp/c.json`, `python3 tests/e2e_browser.py` (needs Chrome + Playwright; start `php tests/serve_for_browser.php` first).
They run on a throw-away SQLite database. They do NOT prove that MySQL behaves the same.

## 8. What is NOT proven or NOT done (be honest with your schools)
1. **MySQL was never available in the build environment.** All tests ran on SQLite with a translation layer. The SQL used is plain and standard, but you must run section 5 and section 7 on the real server before real schools use it. Do this 1–2 days before launch, not on the launch day.
2. **Capacity.** Each school's data is still one JSON document (the audit's PERF-01). Large schools (about 2,500 students with photos) will hit the 25 MB save limit; no load test was done. Photos stored inside the data make this worse. Moving students/fees/attendance into real tables is a separate, larger project.
3. **Reading data.** Any logged-in staff member's browser receives the school's whole data document (students, fees, salaries and so on); pages are hidden by role in the browser, but the server does not yet cut the data down by role on the read side. It does for parents and students, who only get their own children. Staff passwords are never sent. Writing is checked per role on the server.
4. **E-mail** is not implemented (the audit's missing item 7). Password-reset codes go by SMS if you configure a provider, otherwise they wait in the console to be forwarded by hand.
5. **Not tested:** PDF/Excel/print output on real paper, phone/tablet layouts on real devices, load with many users at once.


## Hostinger without SSH
See `HOSTINGER-SETUP-NO-SSH.md`. The package includes a one-time browser installer `setup.php`; use the private setup URL supplied in that guide. Remove setup.php after successful setup.
