# Trying QUENDORA on your own computer (XAMPP, Windows)

This is for TESTING on your computer only. The real server uses DEPLOY.md. Works with the older XAMPP versions that have PHP 7.2 or 7.3 (and with newer ones).

1. Copy the whole folder to `C:\xampp\htdocs\quendora` (so that `C:\xampp\htdocs\quendora\index.html` exists).
2. Open the XAMPP Control Panel and **Start Apache and MySQL**.
3. Open Command Prompt and run:
   ```
   cd C:\xampp\htdocs\quendora
   C:\xampp\php\php.exe tools\install.php --local
   ```
   This creates the database `quendora` itself (you do not need phpMyAdmin), creates the tables, and prints the **console password once**. Write it down.
   It also writes `C:\xampp\htdocs\educore-secrets.php` (your private settings). To start again from zero, delete that file and the `quendora` database in phpMyAdmin and repeat step 3.
4. Open the site by typing the address with **http://** (not https):
   - School site: `http://localhost/quendora/`
   - Console: `http://localhost/quendora/admin.html` (the password from step 3)
5. Create a school in the console, then log in as its owner on the school site.

## If the browser still shows a privacy / security error
- An older copy may have made Chrome remember "go to https". Open the address in a **new Incognito window**, or press Ctrl+Shift+Delete, choose "Cached images and files" and clear it.
- Type `http://localhost/quendora/` yourself. If Chrome insists on https, turn off Settings → Privacy and security → Security → "Always use secure connections" while testing.
- Make sure the address is `localhost` or `127.0.0.1`. Opening it through your computer's name or a network address (`192.168...`) is treated as a real server and HTTPS is required.
- If you see "The service is not available right now": step 3 was not done (or MySQL is not started). Check `C:\xampp\apache\logs\error.log`: the exact reason is written there.

`--local` must never be used on the real server: it allows a database user without password and turns HTTPS off.
