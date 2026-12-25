<?php
require_once __DIR__ . '/panelDatabase.php';
require_once __DIR__ . '/statistics.php';

function etbStatsDb(int $minVersion = 3): ?PDO
{
    try {
        $store = new EtbDatabase();
        if (!@is_file($store->file)) return null;
        $db = $store->connect(false, 300);
        if ((int)$db->query('PRAGMA user_version')->fetchColumn() >= $minVersion) return $db;
    } catch (Throwable $e) {
        error_log('ETB: SQLite недоступна для статистики.');
    }
    return null;
}

function etbRecordStat(string $game, ?float $seconds = null, ?PDO $db = null): void
{
    if ($seconds !== null && (!is_finite($seconds) || $seconds < 0)) return;
    if (!preg_match('/^[1-9][0-9]{0,17}$/D', $game)) return;
    $mark = $seconds === null;
    $db ??= etbStatsDb();
    if ($db) {
        try {
            $stmt = $db->prepare($mark
                ? 'INSERT INTO monitoring_marks(game_number,local_time) VALUES(?,?)'
                : 'INSERT INTO statistics(game_number,execution_ms) VALUES(?,?)');
            $stmt->execute([$game, $mark ? date('Y-m-d H:i:s') : $seconds * 1000]);
            return;
        } catch (Throwable) {
            // Отказ статистики не должен прерывать мониторинг.
        }
    }
    error_log('ETB: не удалось записать статистику в SQLite.');
}

function etbStatsSeconds(PDO $db, string $game): Generator
{
    $stmt = $db->prepare('SELECT execution_ms FROM statistics WHERE game_number=? ORDER BY id');
    $stmt->execute([$game]);
    while (($ms = $stmt->fetchColumn()) !== false) yield (float)$ms / 1000;
}

function etbStatsDuration(PDO $db, string $game): ?int
{
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() >= 4) {
        $clock = $db->prepare('SELECT started_at, stopped_at FROM game_clock WHERE game_number=?');
        $clock->execute([$game]);
        if ($row = $clock->fetch(PDO::FETCH_ASSOC)) {
            return $row['stopped_at'] === null ? null : $row['stopped_at'] - $row['started_at'];
        }
    }
    $stmt = $db->prepare('SELECT local_time FROM monitoring_marks WHERE game_number=? ORDER BY id');
    $stmt->execute([$game]);
    $times = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (etbMonitoringDuration($times) === null) return null;
    return etbMonitoringDuration([$times[0], end($times)]);
}
