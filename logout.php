<?php
require_once __DIR__ . '/function/panelSession.php';
etbSession();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !etbCheckToken()) {
    http_response_code(403);
    exit;
}
$_SESSION = [];
$cookie = session_get_cookie_params();
unset($cookie['lifetime']);
setcookie(session_name(), '', ['expires' => time() - 3600] + $cookie);
session_destroy();
header('Location: /login.php', true, 303);
exit;
