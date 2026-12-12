<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelStatistics.php';
header('Content-Type: application/json; charset=utf-8');
$input = $_POST['arrayLog'] ?? '';
$lines = [];
$duration = null;
if (is_string($input) && preg_match('/^logGames_[0-9]+\.txt$/D', basename($input))) {
    $game = substr(basename($input), 9, -4);
    $db = etbStatsDb();
    if ($db) {
        $summary = etbStatistics(etbStatsSeconds($db, $game));
        if ($summary['resultCount']) {
            echo json_encode($summary + ['duration' => etbStatsDuration($db, $game)], JSON_THROW_ON_ERROR);
            return;
        }
    }
    $path = __DIR__ . '/../files/logFiles/gamesLog/' . basename($input);
    if (is_file($path) && is_readable($path)) {
        $lines = new SplFileObject($path, 'r');
        $id = substr(basename($path), strlen('logGames_'), -4);
        $timePath = __DIR__ . "/../files/logFiles/timeGameLog/timeGameLog_$id.txt";
        if (is_file($timePath) && is_readable($timePath)) {
            $times = file($timePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $duration = etbMonitoringDuration($times ?: []);
        }
    }
}
echo json_encode(etbStatistics($lines) + ['duration' => $duration], JSON_THROW_ON_ERROR);
