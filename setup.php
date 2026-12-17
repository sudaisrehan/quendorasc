<?php
declare(strict_types=1);
/**
 * QUENDORA one-time Hostinger setup wizard.
 * Remove this file after setup. It writes secrets OUTSIDE public_html.
 */
$setupKey = 'cbSzeJI_TKON39o3umaEve08y00FcCSLCbpSDLYfZd4';
$root = __DIR__;
$configPath = dirname($root) . '/educore-secrets.php';
$backupPath = dirname($root) . '/educore-backups';
$authorized = isset($_GET['k']) && hash_equals($setupKey, (string)$_GET['k']);
if (!$authorized) { http_response_code(404); exit('Not found.'); }
// A secrets file already exists (for example from an earlier attempt). If it really works, stop. If it is broken
// (wrong database login, missing tables), the wizard may run again and replace it.
$existingWorks = false;
if (is_file($configPath)) {
    try {
        $old = include $configPath;
        if (is_array($old) && !empty($old['DB_USER'])) {
            $p = new PDO('mysql:host=' . ($old['DB_HOST'] ?? 'localhost') . ';dbname=' . ($old['DB_NAME'] ?? '') . ';charset=utf8mb4', (string)$old['DB_USER'], (string)($old['DB_PASS'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $v = $p->query("SELECT value FROM platform_settings WHERE name = 'schema_version'")->fetchColumn();
            $hashOk = isset($old['ADMIN_PASSWORD_HASH']) && preg_match('/^\$2[aby]\$|^\$argon2/', (string)$old['ADMIN_PASSWORD_HASH']) && strlen((string)($old['APP_SECRET'] ?? '')) >= 32;
            $existingWorks = ($v !== false && (int)$v >= 1 && $hashOk);
        }
    } catch (Throwable $e) { $existingWorks = false; }
    if ($existingWorks) { http_response_code(410); exit('Setup is already completed and working. Delete setup.php from public_html, then open admin.html.'); }
}
session_start();
if (empty($_SESSION['q_setup_csrf'])) $_SESSION['q_setup_csrf'] = bin2hex(random_bytes(32));
$message = '';
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['q_setup_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $message = 'Security check failed. Refresh this page and try again.';
    } else {
        $host = trim((string)($_POST['db_host'] ?? 'localhost'));
        $name = trim((string)($_POST['db_name'] ?? ''));
        $user = trim((string)($_POST['db_user'] ?? ''));
        $pass = (string)($_POST['db_pass'] ?? '');
        $admin = (string)($_POST['admin_pass'] ?? '');
        try {
            if (!extension_loaded('pdo_mysql')) throw new RuntimeException('PHP extension pdo_mysql is not enabled in Hostinger.');
            if (!extension_loaded('mbstring')) throw new RuntimeException('PHP extension mbstring is not enabled in Hostinger.');
            if ($name === '' || $user === '' || $pass === '') throw new RuntimeException('Enter the database name, username and password from Hostinger hPanel.');
            if (strtolower($user) === 'root') throw new RuntimeException('Do not use the MySQL root user. Use the database user created in hPanel (it looks like u123456789_name).');
            if (strlen($admin) < 8) throw new RuntimeException('Console password must be at least 8 characters.');
            $pdo = new PDO('mysql:host='.$host.';dbname='.$name.';charset=utf8mb4', $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
            require_once $root . '/database/schema.php';
            $hasSchools = false; $hasSettings = false;
            try { $pdo->query('SELECT 1 FROM schools LIMIT 1'); $hasSchools = true; } catch (Throwable $e) {}
            try { $pdo->query('SELECT 1 FROM platform_settings LIMIT 1'); $hasSettings = true; } catch (Throwable $e) {}
            if ($hasSchools && !$hasSettings) {
                $count = (int)$pdo->query('SELECT COUNT(*) FROM schools')->fetchColumn();
                if ($count > 0) throw new RuntimeException('This database already contains school records from another version. Setup stopped to protect your data. Use the correct existing database or ask for a migration.');
            }
            $settings = [
                'APP_ENV' => 'production',
                'DB_HOST' => $host,
                'DB_NAME' => $name,
                'DB_USER' => $user,
                'DB_PASS' => $pass,
                'APP_SECRET' => bin2hex(random_bytes(32)),
                'ADMIN_PASSWORD_HASH' => password_hash($admin, PASSWORD_DEFAULT),
                'BACKUP_DIR' => $backupPath,
                'FORCE_HTTPS' => '1'
            ];
            $trustProxy = (!requestLooksHttps() && strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') ? '1' : '0';
            $settings['TRUST_PROXY'] = $trustProxy;
            $body = "<?php\n// QUENDORA private settings. Keep outside public_html.\nreturn " . var_export($settings, true) . ";\n";
            $hadOld = is_file($configPath) ? file_get_contents($configPath) : null; $wroteConfig = true;
            if (file_put_contents($configPath, $body, LOCK_EX) === false) throw new RuntimeException('Could not write private settings outside public_html. Check Hostinger file permissions.');
            @chmod($configPath, 0600);
            putenv('EDUCORE_CONFIG='.$configPath);
            require_once $root . '/config.php';
            require_once $root . '/includes/helpers.php';
            require_once $root . '/includes/dbx.php';
            require_once $root . '/includes/blocks.php';
            require_once $root . '/includes/templates.php';
            requireConfiguration();
            $pdo = db();
            foreach (schemaTables() as $table => $ddl) $pdo->exec($ddl);
            upsert($pdo, 'platform_settings', ['name' => 'schema_version', 'value' => (string)SCHEMA_VERSION], ['name']);
            installBlocks($pdo);
            installTemplates($pdo);
            if (!is_dir($backupPath) && !mkdir($backupPath, 0750, true) && !is_dir($backupPath)) {
                throw new RuntimeException('Database was configured, but the backup directory could not be created. Create it manually outside public_html.');
            }
            if (!is_writable($backupPath)) throw new RuntimeException('Database was configured, but the backup directory is not writable. Fix its permissions.');
            $done = true;
            @unlink(__FILE__);
        } catch (Throwable $e) {
            if (!empty($wroteConfig)) { if ($hadOld !== null) { @file_put_contents($configPath, $hadOld, LOCK_EX); } elseif (is_file($configPath)) { @unlink($configPath); } }
            error_log('[QUENDORA SETUP] '.$e->getMessage());
            $message = $e->getMessage();
        }
    }
}
function requestLooksHttps(): bool {
    return (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
}
function serverChecks(string $root, string $configPath): array {
    $parent = dirname($root);
    $c = [];
    $c[] = ['PHP version ' . PHP_VERSION . ' (7.2 or newer needed)', version_compare(PHP_VERSION, '7.2.0', '>=')];
    foreach (['pdo_mysql', 'mbstring', 'json', 'openssl'] as $e) $c[] = ['PHP extension ' . $e, extension_loaded($e)];
    $c[] = ['Folder above public_html is writable (private settings go there)', is_dir($parent) && is_writable($parent)];
    $c[] = ['Connection is HTTPS', requestLooksHttps() || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'];
    return $c;
}
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>QUENDORA Hostinger Setup</title>
<style>
body{font-family:system-ui,Arial;background:#0b1728;color:#eef5ff;margin:0;padding:28px 14px}.wrap{max-width:560px;margin:auto;background:#142740;border:1px solid #31506d;border-radius:18px;padding:24px;box-sizing:border-box}h1{margin:0 0 8px}p{color:#b8c9dc;line-height:1.5}.field{margin:16px 0}label{display:block;font-weight:650;margin-bottom:7px}input{width:100%;box-sizing:border-box;padding:13px;border-radius:9px;border:1px solid #52708e;background:#09182a;color:white;font-size:16px}button{width:100%;padding:14px;border:0;border-radius:10px;background:#38d6bd;color:#062b2a;font-weight:800;font-size:16px;cursor:pointer}.msg{padding:12px;border-radius:9px;background:#4b2730;color:#ffd9df;margin:14px 0}.ok{background:#174638;color:#d4fff0}.small{font-size:13px}
</style></head><body><main class="wrap">
<?php if ($done): ?>
<h1>QUENDORA setup completed</h1><p class="ok">Database tables and private settings were created. The setup script has removed itself.</p>
<p>Open <a style="color:#5ce4d0" href="admin.html">admin.html</a> and sign in with the console password you entered during setup.</p>
<p class="small">Keep a safe copy of your database backups. Do not upload your private settings file into public_html.</p>
<?php else: ?>
<h1>QUENDORA Hostinger Setup</h1><p>Enter the MySQL details shown in Hostinger hPanel → Databases. This wizard creates the private configuration outside public_html and initializes the application tables. It does not drop existing tables.</p>
<ul class="small" style="list-style:none;padding:0"><?php foreach (serverChecks($root, $configPath) as $chk): ?><li><?= $chk[1] ? '&#9989;' : '&#10060;' ?> <?=h($chk[0])?></li><?php endforeach; ?></ul>
<?php if ($message !== ''): ?><div class="msg"><?=h($message)?></div><?php endif; ?>
<form method="post" autocomplete="off">
<input type="hidden" name="csrf" value="<?=h($_SESSION['q_setup_csrf'])?>">
<div class="field"><label>Database host</label><input name="db_host" value="<?=h((string)($_POST['db_host'] ?? 'localhost'))?>" required></div>
<div class="field"><label>Database name</label><input name="db_name" value="<?=h((string)($_POST['db_name'] ?? ''))?>" required></div>
<div class="field"><label>Database username</label><input name="db_user" value="<?=h((string)($_POST['db_user'] ?? ''))?>" required></div>
<div class="field"><label>Database password</label><input type="password" name="db_pass" required></div>
<div class="field"><label>Platform console password</label><input type="password" name="admin_pass" value="" minlength="8" required><p class="small">Enter the password you chose. It will be stored as a secure hash. A longer unique password is strongly recommended.</p></div>
<button type="submit">Connect database and finish setup</button></form>
<p class="small">This one-time setup link is private. Do not share it. After success, confirm setup.php has disappeared from public_html.</p>
<?php endif; ?></main></body></html>
