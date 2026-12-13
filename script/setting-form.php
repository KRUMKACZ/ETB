<?php
require_once __DIR__ . '/../function/panelGuard.php';

if (!etbCheckToken()) {
    http_response_code(403);
    echo json_encode(['msg' => 'EXPIRED']);
    return;
}
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../function/panelSettings.php';
$keys = __DIR__ . '/../arrays/keys.php';
if (is_readable($keys)) require $keys;
$key = $_POST['keyBot'] ?? null;
$valid = false;
if (is_string($key) && $key !== '' && is_array($dataKeyBot ?? null)) {
    foreach ($dataKeyBot as $candidate) {
        if (is_scalar($candidate) && hash_equals((string)$candidate, $key)) $valid = true;
    }
}
if (!$valid) {
    echo json_encode(['msg'=>'ERROR']);
    return;
}
try {
    etbSaveSettings(new EtbDatabase(), $_POST);
    echo json_encode(['msg'=>'SUCCESS']);
} catch (InvalidArgumentException) {
    echo json_encode(['msg'=>'INVALID']);
} catch (Throwable $error) {
    error_log('ETB settings: '.get_class($error).' at '.basename($error->getFile()).':'.$error->getLine());
    echo json_encode(['msg'=>'STORAGE']);
}
