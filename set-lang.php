<?php
// ============================================================
// Language Switcher (XHR-friendly endpoint)
// POST /set-lang.php  { lang: 'en' | 'am' }
// Or GET ?lang=en  for plain redirect
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
$lang = trim($_REQUEST['lang'] ?? 'en');
set_lang($lang);   // saves to session + cookie

$redirect = $_SERVER['HTTP_REFERER'] ?? '/';
if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    echo json_encode(['ok'=>true,'lang'=>current_lang()]);
} else {
    header('Location: ' . $redirect);
}
exit;
