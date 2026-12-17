# QUENDORA — Hostinger setup (no SSH needed)

This is the fixed package. It fixes the two problems you saw on Hostinger:

- **500 Internal Server Error** — caused by server rules in the `.htaccess` files that Hostinger (LiteSpeed) does not accept. They were rewritten with simple rules that work.
- **"The service is not available right now"** — this message appears when the private settings file (database login + secret) is missing or wrong. The setup wizard below creates it, and can now also repair a broken earlier attempt.

## Step 1 — Clean the old upload
In hPanel → File Manager → `public_html`: **delete everything** from the earlier upload (select all, delete).
Also delete the file `educore-secrets.php` if it exists in the folder ABOVE `public_html` (the wizard can replace it, but a clean start is easiest).
Do NOT delete your database.

## Step 2 — Upload
Extract this ZIP on your computer. In File Manager open `public_html` and upload **all files and folders from inside the ZIP** (or upload the ZIP into `public_html` and use "Extract", then make sure `index.html` and `api.php` sit directly in `public_html`, not in a sub-folder). Hidden files such as `.htaccess` must be uploaded too (File Manager → Settings → "Show hidden files").

## Step 3 — Database
hPanel → Databases → MySQL Databases: create a database, a database user and a password. Hostinger adds a prefix, so the real names look like `u123456789_quendora` and `u123456789_user`. Write down the exact name, user and password. Host is almost always `localhost`.
PHP version (hPanel → Advanced → PHP Configuration): use **8.1 or newer**, and make sure `pdo_mysql`, `mbstring`, `json`, `openssl` are ticked.
Also check that SSL is active for your domain (hPanel → Security → SSL).

## Step 4 — Run the one-time wizard
Open (replace YOUR-DOMAIN):

`https://YOUR-DOMAIN/setup.php?k=cbSzeJI_TKON39o3umaEve08y00FcCSLCbpSDLYfZd4`

The top of the page shows a server check (all lines should have a green tick). Enter the database host, name, user and password, and choose your console password (use 10+ characters; it is stored only as a hash).
When it says "setup completed", `setup.php` deletes itself. Check in File Manager that it is gone.

## Step 5 — Use it
- Platform console: `https://YOUR-DOMAIN/admin.html` (your console password).
- Schools log in from `index.html`.

## If something still fails
- **500 error:** hPanel → Websites → Manage → Advanced → *Error logs* shows the exact line. Send me that line (never send passwords).
- **"service is not available":** the settings file is missing or the database login is wrong. Run the wizard link again — it will replace a broken settings file.
- **Blank/redirect loop:** SSL must be active, then clear the browser cache.

## Safety
- Never put `educore-secrets.php` inside `public_html`. The wizard writes it one folder above.
- Set up daily backups and download copies away from the hosting.
- Test with a demo school before entering real student data.
