<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/statistics.php';
header('Content-Type: application/json; charset=utf-8');
$input = $_POST['arrayLog'] ?? '';
$lines = [];
$duration = null;
if (is_string($input) && preg_match('/^logGames_[0-9]+\.txt$/D', basename($input))) {
    $path = __DIR__ . '/../files/logFiles/gamesLog/' . basename($input);
    if (is_file($path) && is_readable($path)) {
        $lines = new SplFileObject($path, 'r');
        $id = substr(basename($path), strlen('logGames_'), -4);
        $timePath = __DIR__ . "/../files/logFiles/timeGameLog/timeGameLog_$id.txt";
        if (is_file($timePath) && is_readable($timePath)) {
            $times = file($timePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (isset($times[0], $times[1])) {
                $start = strtotime($times[0]);
                $end = strtotime($times[1]);
                if ($start !== false && $end !== false && $end >= $start) {
                    $duration = $end - $start;
                }
            }
        }
    }
}
echo json_encode(etbStatistics($lines) + ['duration' => $duration], JSON_THROW_ON_ERROR);
