<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelWebhook.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !etbCheckToken()) {
    http_response_code(403);
    echo json_encode(['state' => 'error', 'title' => 'Обновите страницу', 'message' => 'Сессия устарела. Войдите в панель заново.']);
    return;
}
require_once __DIR__ . '/../config/telegramConfig.php';
$address = is_string($_POST['ngrok'] ?? null) ? $_POST['ngrok'] : '';
echo json_encode(etbSetWebhook($address, 'etbWebhookApi'), JSON_THROW_ON_ERROR);
