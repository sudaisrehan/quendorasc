<?php
/**
 * QUENDORA — the school app (what a school sees after logging in).
 * This file only assembles the page: every screen is its own file in app/
 *   app/partials/  boot loader, access-blocked screen, lock screen, sidebar, top bar, toast
 *   app/pages/     one file per page (dashboard, students, fees, ...)
 *   app/modals/    one file per pop-up window
 * Styles are in css/app/, scripts in js/app/.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/security.php';
hardenPhp(); sendSecurityHeaders(true); enforceHttps(true);
function part(string $file): void { include __DIR__ . '/app/' . $file; }
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https:; font-src 'self' data:; connect-src 'self'; frame-src https://www.google.com https://maps.google.com https://www.youtube-nocookie.com; media-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0f766e">
  <meta name="description" content="School management dashboard for students, fees, attendance, teachers and academic records.">
  <title>QUENDORA — My School</title>
  <link rel="stylesheet" href="css/app/01-base.css?v=20261112">
  <link rel="stylesheet" href="css/app/02-lock-screen.css?v=20261112">
  <link rel="stylesheet" href="css/app/03-reset.css?v=20261112">
  <link rel="stylesheet" href="css/app/04-sidebar.css?v=20261112">
  <link rel="stylesheet" href="css/app/05-topbar.css?v=20261112">
  <link rel="stylesheet" href="css/app/06-content.css?v=20261112">
  <link rel="stylesheet" href="css/app/07-buttons.css?v=20261112">
  <link rel="stylesheet" href="css/app/08-dashboard.css?v=20261112">
  <link rel="stylesheet" href="css/app/09-tables.css?v=20261112">
  <link rel="stylesheet" href="css/app/10-meetings-widget.css?v=20261112">
  <link rel="stylesheet" href="css/app/11-toolbar.css?v=20261112">
  <link rel="stylesheet" href="css/app/12-admissions.css?v=20261112">
  <link rel="stylesheet" href="css/app/13-attendance.css?v=20261112">
  <link rel="stylesheet" href="css/app/14-fees.css?v=20261112">
  <link rel="stylesheet" href="css/app/15-promotions.css?v=20261112">
  <link rel="stylesheet" href="css/app/16-teachers.css?v=20261112">
  <link rel="stylesheet" href="css/app/17-meetings.css?v=20261112">
  <link rel="stylesheet" href="css/app/18-reports.css?v=20261112">
  <link rel="stylesheet" href="css/app/19-settings.css?v=20261112">
  <link rel="stylesheet" href="css/app/20-modal.css?v=20261112">
  <link rel="stylesheet" href="css/app/21-receipt.css?v=20261112">
  <link rel="stylesheet" href="css/app/22-responsive.css?v=20261112">
  <link rel="stylesheet" href="css/app/23-student-profile.css?v=20261222">
  <link rel="stylesheet" href="css/app/24-teacher-profile.css?v=20261112">
  <link rel="stylesheet" href="css/app/25-modules.css?v=20261112">
  <link rel="stylesheet" href="css/app/26-sidebar-drawer.css?v=20261112">
  <link rel="stylesheet" href="css/app/27-assistant.css?v=20261112">
  <link rel="stylesheet" href="css/app/28-school-access.css?v=20261112">
  <link rel="stylesheet" href="css/app/school-access.css?v=20261112">
  <link rel="stylesheet" href="css/app/29-extra-modules.css?v=20261206">
  <link rel="stylesheet" href="css/app/30-sidebar-v2.css?v=20261112">
  <link rel="stylesheet" href="css/app/31-cards-certs.css?v=20261215b">
  <link rel="stylesheet" href="css/app/32-growth.css?v=20261126">
  <link rel="stylesheet" href="css/app/33-applications.css?v=20261209">
  <script src="js/shared/boot-app.js?v=20261204"></script>
  <script src="js/shared/multi-page-links.js?v=20261110"></script>
</head>
<body class="app-locked">
  <?php part('partials/boot-loader.html'); ?>
  <?php part('partials/access-blocked.html'); ?>
  <?php part('partials/lock-screen.html'); ?>

  <div class="app-shell">
    <?php part('partials/sidebar.html'); ?>

    <main class="main-area">
      <?php part('partials/topbar.html'); ?>

      <div class="content">
        <?php part('partials/print-header.html'); ?>
        <?php part('pages/dashboard.html'); ?>
        <?php part('pages/students.html'); ?>
        <?php part('pages/student-profile.html'); ?>
        <?php part('pages/admissions.html'); ?>
        <?php part('pages/student-attendance.html'); ?>
        <?php part('pages/fees.html'); ?>
        <?php part('pages/fines.html'); ?>
        <?php part('pages/promotions.html'); ?>
        <?php part('pages/teachers.html'); ?>
        <?php part('pages/teacher-attendance.html'); ?>
        <?php part('pages/salaries.html'); ?>
        <?php part('pages/books.html'); ?>
        <?php part('pages/meetings.html'); ?>
        <?php part('pages/reports.html'); ?>
        <?php part('pages/settings.html'); ?>
      </div>
    </main>
  </div>

  <?php part('modals/teacher.html'); ?>
  <?php part('modals/teacher-profile.html'); ?>
  <?php part('modals/book.html'); ?>
  <?php part('modals/meeting.html'); ?>
  <?php part('modals/student-search.html'); ?>
  <?php part('modals/receipt.html'); ?>

  <?php part('partials/toast.html'); ?>

  <script src="js/shared/site-config.js?v=20261110"></script>
  <script src="js/shared/site-core.js?v=20261110"></script>
  <script src="js/shared/app-credit.js?v=20261110"></script>
  <script src="js/shared/eye.js?v=20261110"></script>
  <script src="js/app/sync.js?v=20261204"></script>
  <script src="js/app/main.js?v=20261223"></script>
  <script src="js/app/qr.js?v=20261112"></script>
  <script src="js/app/modules-extra.js?v=20261112"></script>
  <script src="js/app/applications.js?v=20261214"></script>
  <script src="js/app/school-menus.js?v=20261216"></script>
  <script src="js/app/templates-dyn.js?v=20261215b"></script>
  <script src="js/app/modules-cards.js?v=20261219b"></script>
  <script src="js/app/dynamic-options.js?v=20261113"></script>
  <script src="js/app/fee-slips.js?v=20261115"></script>
  <script src="js/app/fee-plan.js?v=20261115"></script>
  <script src="js/app/geo-attendance.js?v=20261115"></script>
  <script src="js/app/modules.js?v=20261215"></script>
  <script src="js/app/assistant.js?v=20261112"></script>
  <script src="js/app/sidebar-icons.js?v=20261112"></script>
</body>
</html>
