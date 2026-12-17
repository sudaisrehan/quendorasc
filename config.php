<?php
/**
 * QUENDORA — configuration.
 *
 * NOTHING SECRET IS WRITTEN IN THIS FILE.
 * Secrets (database login, console password hash, application secret) are read, in this order, from
 *   1. environment variables named EDUCORE_<NAME>   (for example EDUCORE_DB_PASS), or
 *   2. a private file that returns an array:  the path in EDUCORE_CONFIG, else ../educore-secrets.php
 *      (one folder ABOVE the web root), else ./config.local.php (only if you cannot use the other two).
 * Create that file with:  php tools/install.php   (see DEPLOY.md).
 *
 * If a required secret is missing the application refuses to start (it never falls back to a default password).
 */

/** Read one setting from the environment or the private secrets file. */
function cfg(string $name, $default = null) {
    static $file = null;
    $env = getenv('EDUCORE_' . $name);
    if ($env !== false && $env !== '') return $env;
    if ($file === null) {
        $file = [];
        $candidates = [];
        $p = getenv('EDUCORE_CONFIG'); if ($p !== false && $p !== '') $candidates[] = $p;
        $candidates[] = dirname(__DIR__) . '/educore-secrets.php';
        $candidates[] = __DIR__ . '/config.local.php';
        foreach ($candidates as $c) {
            if (is_file($c) && is_readable($c)) { $r = (static function ($f) { return include $f; })($c); if (is_array($r)) { $file = $r; break; } }
        }
    }
    return array_key_exists($name, $file) ? $file[$name] : $default;
}

/** Stop with a generic message for visitors; the real reason goes to the server log only. */
function configFail(string $why): void {
    error_log('[QUENDORA] configuration problem: ' . $why);
    if (PHP_SAPI === 'cli') { fwrite(STDERR, "QUENDORA is not configured: $why\nRun: php tools/install.php\n"); exit(1); }
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'The service is not available right now. Please try again later.']);
    exit;
}

define('APP_ENV', (string)cfg('APP_ENV', 'production'));            // production | development | test
define('IS_PRODUCTION', APP_ENV === 'production');

// ---- Database (never root with an empty password in production) ----
define('DB_HOST', (string)cfg('DB_HOST', 'localhost'));
define('DB_NAME', (string)cfg('DB_NAME', 'educore_school'));
define('DB_USER', (string)cfg('DB_USER', ''));
define('DB_PASS', (string)cfg('DB_PASS', ''));
define('DB_PORT', (string)cfg('DB_PORT', ''));

// ---- Secrets ----
// Console (admin.html) password, stored only as a bcrypt hash. Generate with: php tools/install.php
define('PLATFORM_ADMIN_PASSWORD_HASH', (string)cfg('ADMIN_PASSWORD_HASH', ''));
// Application secret: mixed into every stored password hash (a stolen database alone cannot be cracked). 32+ random characters.
define('APP_SECRET', (string)cfg('APP_SECRET', ''));

// ---- Where files go (must be OUTSIDE the web root) ----
define('BACKUP_DIR', rtrim((string)cfg('BACKUP_DIR', dirname(__DIR__) . '/educore-backups'), '/\\'));
define('FORCE_HTTPS', filter_var(cfg('FORCE_HTTPS', IS_PRODUCTION ? '1' : '0'), FILTER_VALIDATE_BOOLEAN));
define('SESSION_DAYS', max(1, min(30, (int)cfg('SESSION_DAYS', 7))));
define('SECURE_COOKIES', FORCE_HTTPS);

// ---- Multi-school platform settings -------------------------------------------------
define('PLATFORM_NAME', 'QUENDORA');
define('TRIAL_DAYS', 3);                         // length of the free trial
define('PLATFORM_CONTACT', 'Please contact the QUENDORA team on WhatsApp to pay your fee.');

// ---- Fees (starting values; after the first run you change them in the console and the console values win) ----
define('PRICE_CURRENCY', 'PKR');
define('PRICE_REGISTRATION', 20000);
define('PRICE_FIRST_MONTH', 1000);
define('PRICE_MONTHLY', 1000);
define('ALLOW_FREE_TRIAL', false);
define('REMIND_DAYS', 5);
// Old single-school import is OFF: a fresh installation never adopts old data and never creates a default owner login.
define('LEGACY_IMPORT_ON_FIRST_SIGNUP', false);

// ---- Parent / student portal ----
// true  = also accept the OLD guessable secrets (last 10 digits of the phone / date of birth). Keep false.

// ---- Login protection ----
define('LOGIN_ACCOUNT_MAX', 8);       // wrong passwords per ACCOUNT before that account waits
define('LOGIN_ACCOUNT_WINDOW', 900);  // seconds
define('LOGIN_IP_MAX', 80);           // wrong passwords per connection (IP) - high, because a whole school may share one IP
define('LOGIN_IP_WINDOW', 900);

// ---- Forgot password: one-time code (OTP) sent to the school's registered mobile number ----
define('OTP_MINUTES', 10);
define('OTP_MAX_WRONG', 5);
define('OTP_RESEND_SECONDS', 60);
define('OTP_MAX_PER_HOUR', 4);
// A mobile number may ask for this many codes in total. After that it is BLOCKED and the page says to contact the support / management
// team. The team opens it again from the console (Password resets -> Blocked numbers). OTP_BLOCK_HOURS = 0 means "only the team can open it";
// a number such as 24 lets it open by itself after that many hours.
define('OTP_MAX_SENDS', max(1, (int)cfg('OTP_MAX_SENDS', 3)));
define('OTP_BLOCK_HOURS', max(0, (int)cfg('OTP_BLOCK_HOURS', 0)));
// Automatic WhatsApp delivery (WhatsApp Business Cloud API, https://developers.facebook.com/docs/whatsapp/cloud-api).
// Create an AUTHENTICATION template (category "Authentication", with the copy-code button) and put its name here.
// All four values must be filled in; otherwise the code is sent by the SMS provider below, or waits in the console.
define('WA_PHONE_ID', (string)cfg('WA_PHONE_ID', ''));     // the "Phone number ID" of your WhatsApp Business number
define('WA_TOKEN', (string)cfg('WA_TOKEN', ''));           // permanent access token of a System User
define('WA_TEMPLATE', (string)cfg('WA_TEMPLATE', ''));     // template name, e.g. quendora_otp
define('WA_LANG', (string)cfg('WA_LANG', 'en'));           // template language code, e.g. en or en_US
define('WA_API_VERSION', (string)cfg('WA_API_VERSION', 'v21.0'));
define('WA_API_BASE', rtrim((string)cfg('WA_API_BASE', 'https://graph.facebook.com'), '/'));   // only changed for testing
// SMS provider (optional). Use {to}, {text}, {key}. Example:
//   EDUCORE_SMS_URL = https://sms.example.com/api/send?apikey={key}&sender=QUENDORA&to={to}&message={text}
// Nothing filled in: the code waits in the console under "Password resets" so you can forward it yourself.
define('SMS_URL', (string)cfg('SMS_URL', ''));
define('SMS_API_KEY', (string)cfg('SMS_API_KEY', ''));
define('SMS_METHOD', (string)cfg('SMS_METHOD', 'GET'));
define('SMS_POST_BODY', (string)cfg('SMS_POST_BODY', ''));
define('SMS_COUNTRY_CODE', (string)cfg('SMS_COUNTRY_CODE', '92'));

// Backups are written by tools/backup.php (run from cron) into BACKUP_DIR. Files are kept this many years (0 = forever).
define('BACKUP_KEEP_YEARS', 15);

/** Checks everything the application needs. Called once per request by api.php / app.php. */
function requireConfiguration(): void {
    if (APP_ENV === 'test') return;
    if (!in_array(APP_ENV, ['production', 'development'], true)) configFail('APP_ENV must be production or development.');
    if (DB_USER === '') configFail('DB_USER is not set.');
    if (IS_PRODUCTION && strtolower(DB_USER) === 'root') configFail('DB_USER must not be root in production. Create a dedicated MySQL user (see DEPLOY.md).');
    if (IS_PRODUCTION && DB_PASS === '') configFail('DB_PASS is empty. Use a strong database password.');
    if (strlen(APP_SECRET) < 32) configFail('APP_SECRET must be at least 32 characters.');
    if (!preg_match('/^\$2[aby]\$|^\$argon2/', PLATFORM_ADMIN_PASSWORD_HASH)) configFail('ADMIN_PASSWORD_HASH is missing or is not a password hash.');
    $web = realpath(__DIR__);
    $bak = realpath(BACKUP_DIR) ?: BACKUP_DIR;
    if ($web && strpos(rtrim($bak, '/\\') . '/', rtrim($web, '/\\') . '/') === 0) configFail('BACKUP_DIR must be outside the web root.');
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $opts = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        if (APP_ENV === 'test') {            // automated tests only (tests/ folder is not shipped to the server)
            require_once __DIR__ . '/tests/TestPDO.php';
            $pdo = new TestPDO('sqlite:' . (string)cfg('TEST_DB', ':memory:'));
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $pdo;
        }
        $dsn = 'mysql:host=' . DB_HOST . (DB_PORT !== '' ? ';port=' . DB_PORT : '') . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
    }
    return $pdo;
}
