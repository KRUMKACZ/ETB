<?php
require_once __DIR__ . '/../function/panelGuard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (!etbCheckToken()) {
    http_response_code(403);
    echo json_encode(['msg' => 'EXPIRED']);
    return;
}
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../function/panelSettings.php';
try {
    etbSaveSettings(new EtbDatabase(), $_POST);
    echo json_encode(['msg'=>'SUCCESS']);
} catch (InvalidArgumentException) {
    echo json_encode(['msg'=>'INVALID']);
} catch (Throwable $error) {
    error_log('ETB settings: '.get_class($error).' at '.basename($error->getFile()).':'.$error->getLine());
    echo json_encode(['msg'=>'STORAGE']);
}
