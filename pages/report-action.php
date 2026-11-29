<?php
/*
 * Receives the Report pop-up (POST). Checks the login, the CSRF token and the abuse limits
 * (see includes/reports.php), saves the report and goes back to the page you were on.
 */
require_once __DIR__ . '/../includes/init.php';

// Back to the page we came from - only our own page names are accepted.
$back = (string) ($_POST['back'] ?? 'home.php');
if (!preg_match('/^[a-z-]+\.php(\?[A-Za-z0-9=&_%.-]*)?$/', $back) || str_starts_with($back, 'report-action')) {
    $back = 'home.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($back);
}
$me = current_user();
if ($me === null) {
    redirect('login.php');
}
if (!csrf_valid($_POST['csrf'] ?? null)) {
    flash_set('Your session expired. Please try again.', 'error');
    redirect($back);
}

[$ok, $message] = report_create(
    $me['id'],
    (string) ($_POST['type'] ?? ''),
    (int) ($_POST['id'] ?? 0),
    (string) ($_POST['reason'] ?? ''),
    (string) ($_POST['details'] ?? '')
);
flash_set($message, $ok ? 'ok' : 'error');
redirect($back);
