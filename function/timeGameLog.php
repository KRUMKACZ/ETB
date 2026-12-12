<?php
require_once __DIR__ . '/panelGuard.php';
require_once __DIR__ . '/panelStatistics.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !etbCheckToken()) {
    http_response_code(403);
    exit;
}
$path = __DIR__ . '/../files/data.txt';
$data = is_readable($path) ? file($path, FILE_IGNORE_NEW_LINES) : [];
etbRecordStat(trim($data[7] ?? ''));
