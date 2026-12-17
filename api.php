<?php
/**
 * QUENDORA — multi-school API
 *
 * Every school has its own login and its own data. A request never says "which school":
 * the school is always taken from the server-side session token, so one school can never
 * read or write another school's data.
 *
 *   GET  api.php?action=public            -> platform info (trial length, contact)
 *   POST {action:"register", mode:"trial"|"signup", ...}   -> create a school (3-day free trial)
 *   POST {action:"login", code, role, username, secret} -> session token
 *   GET  api.php?action=state             -> { ok, settings, data, school, session }   (X-Auth-Token header)
 *   POST {action:"save", base, ops, logs, geo} -> { ok, version, merged, receipts }      (X-Auth-Token header; only the CHANGES are sent)
 *   POST {action:"forgot_start", phone, code?} / {action:"forgot_verify", phone, otp, secret}  -> forgot password with a one-time code (OTP)
 *   POST {action:"app_submit" | "app_list" | "app_update" | "app_withdraw"}  -> applications written by parents / students and answered by the school (api/applications.php)
 *   POST {action:"logout"}
 *   GET  api.php?action=blocks&kind=blog|review|career|faq|screen|stat|notice  -> website content blocks
 *   GET  api.php?action=templates         -> active ID-card / certificate templates, sizes, types, colours (school login)
 *   admin_login / admin_templates / admin_list / admin_update / admin_blocks / admin_upload   -> platform console (admin.html)
 *
 * The app loads the school's state, edits it in memory and pushes only its CHANGES back; the server checks every
 * change against the person's role and merges it with what others saved. State is stored per school.
 */

declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/security.php';
hardenPhp();
requireConfiguration();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
sendSecurityHeaders(false);
enforceHttps(false);

// ---- shared code (includes/) ----
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/dbx.php';
require_once __DIR__ . '/database/schema.php';
require_once __DIR__ . '/includes/throttle.php';
require_once __DIR__ . '/includes/logins.php';
require_once __DIR__ . '/includes/access.php';
require_once __DIR__ . '/includes/state.php';
require_once __DIR__ . '/includes/docmerge.php';
require_once __DIR__ . '/includes/backups.php';
require_once __DIR__ . '/includes/pricing.php';
require_once __DIR__ . '/includes/blocks.php';
require_once __DIR__ . '/includes/templates.php';
require_once __DIR__ . '/includes/sms.php';

// ---- one file per feature (api/) ----
require_once __DIR__ . '/api/register.php';
require_once __DIR__ . '/api/login.php';
require_once __DIR__ . '/api/reset.php';
require_once __DIR__ . '/api/state.php';
require_once __DIR__ . '/api/applications.php';
require_once __DIR__ . '/api/promo.php';
require_once __DIR__ . '/api/payments.php';
require_once __DIR__ . '/api/contact.php';
require_once __DIR__ . '/api/admin-auth.php';
require_once __DIR__ . '/api/admin-schools.php';
require_once __DIR__ . '/api/admin-data.php';
require_once __DIR__ . '/api/admin-payments.php';
require_once __DIR__ . '/api/admin-promos.php';
require_once __DIR__ . '/api/admin-enquiries.php';
require_once __DIR__ . '/api/admin-settings.php';
require_once __DIR__ . '/api/admin-resets.php';

/* ---------- router ---------- */
$method = $_SERVER['REQUEST_METHOD'];
$action = (string)($_GET['action'] ?? ($method === 'POST' ? (jsonBody()['action'] ?? '') : ''));

try {
    $pdo = db();
    requireSchemaCurrent($pdo);   // the tables are created ONCE by tools/install.php, never while serving a request
    loadFees($pdo);
    if ($action === 'public' && $method === 'GET') respond(['ok' => true, 'trialDays' => TRIAL_DAYS, 'trialEnabled' => ALLOW_FREE_TRIAL, 'contact' => PLATFORM_CONTACT, 'platform' => PLATFORM_NAME] + publicPlatform($pdo));
    if ($action === 'blocks' && $method === 'GET') doBlocksPublic($pdo);
    if ($action === 'templates' && $method === 'GET') doTemplatesPublic($pdo);
    if ($action === 'state' && $method === 'GET') doState($pdo);
    if ($action === 'version' && $method === 'GET') doVersion($pdo);
    if ($method === 'POST') {
        switch ($action) {
            case 'register': doRegister($pdo); break;
            case 'login': doLogin($pdo); break;
            case 'forgot_start': doForgotStart($pdo); break;
            case 'forgot_verify': doForgotVerify($pdo); break;
            case 'save': doSave($pdo); break;
            case 'unlock': doUnlock($pdo); break;
            case 'reserve_receipt': doReserveReceipt($pdo); break;
            case 'owner_credentials': doOwnerCredentials($pdo); break;
            case 'export_data': doExportData($pdo); break;
            case 'restore_data': doRestoreData($pdo); break;
            case 'issue_student_pins': doIssueStudentPins($pdo); break;
            case 'change_code': doChangeCode($pdo); break;
            case 'app_submit': doAppSubmit($pdo); break;
            case 'app_list': doAppList($pdo); break;
            case 'app_update': doAppUpdate($pdo); break;
            case 'app_withdraw': doAppWithdraw($pdo); break;
            case 'logout':
                $t = tokenFromRequest();
                if ($t !== '') $pdo->prepare('DELETE FROM school_sessions WHERE token = ?')->execute([$t]);
                respond(['ok' => true]);
            case 'admin_login': doAdminLogin($pdo); break;
            case 'admin_list': doAdminList($pdo); break;
            case 'admin_update': doAdminUpdate($pdo); break;
            case 'admin_maps': doAdminMapsResolve($pdo); break;
            case 'admin_school': doAdminSchool($pdo); break;
            case 'admin_documents': doAdminDocuments($pdo); break;
            case 'admin_data': doAdminData($pdo); break;
            case 'admin_export': doAdminExport($pdo); break;
            case 'admin_create': doAdminCreate($pdo); break;
            case 'admin_enquiries': doAdminEnquiries($pdo); break;
            case 'admin_settings': doAdminSettings($pdo); break;
            case 'admin_resets': doAdminResets($pdo); break;
            case 'contact': doContact($pdo); break;
            case 'check_code': doCheckCode($pdo); break;
            case 'quote': doQuote($pdo); break;
            case 'pay': doPay($pdo); break;
            case 'admin_payments': doAdminPayments($pdo); break;
            case 'admin_promos': doAdminPromos($pdo); break;
            case 'admin_blocks': doAdminBlocks($pdo); break;
            case 'admin_upload': doAdminUpload($pdo); break;
            case 'admin_templates': doAdminTemplates($pdo); break;
        }
    }
    if ($action === 'admin_list') doAdminList($pdo);
    fail('Unknown action.', 404);
} catch (Throwable $e) {
    safeErrorReply($e);   // the visitor gets a reference number only; the details go to the server log
}
