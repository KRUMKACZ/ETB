<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelStatistics.php';
header('Content-Type: application/json; charset=utf-8');
$game = $_POST['arrayLog'] ?? '';
if (!is_string($game) || !preg_match('/^[1-9][0-9]{0,17}$/D', $game)) {
    http_response_code(400);
    echo json_encode(etbStatistics([]) + ['duration' => null], JSON_THROW_ON_ERROR);
    return;
}
try {
    $db = etbStatsDb();
    if (!$db) throw new RuntimeException('SQLite unavailable');
    $summary = etbStatistics(etbStatsSeconds($db, $game));
    echo json_encode($summary + ['duration' => etbStatsDuration($db, $game)], JSON_THROW_ON_ERROR);
} catch (Throwable) {
    error_log('ETB: не удалось получить статистику SQLite.');
    http_response_code(503);
    echo '{}';
}
