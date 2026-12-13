<?php
require_once __DIR__ . '/panelDelivery.php';
require_once __DIR__ . '/panelSettings.php';
require_once __DIR__ . '/panelStatistics.php';

function etbMonitorDb(): ?PDO
{
    $db = etbStatsDb();
    return $db && (int)$db->query('PRAGMA user_version')->fetchColumn() >= 7 ? $db : null;
}

function etbPrepareGame(PDO $db, array $settings): EtbDelivery
{
    if ($settings['reset_pending']) {
        $db->beginTransaction();
        try {
            $q = $db->prepare('UPDATE settings SET reset_pending=0 WHERE id=1 AND revision=? AND reset_pending=1');
            $q->execute([$settings['revision']]);
            if ($q->rowCount() !== 1) throw new RuntimeException('Настройки изменились.');
            $db->exec('DELETE FROM delivery_receipts');
            $db->prepare('UPDATE delivery_state SET level_number=?,level_id=NULL,notified_event=NULL,
                pending_header=NULL,legacy_hint=0,legacy_message=0 WHERE id=1')->execute([$settings['initial_level']]);
            $db->commit();
        } finally {
            if ($db->inTransaction()) $db->rollBack();
        }
    }
    return new EtbDelivery($db, $settings['revision']);
}

function etbRunnerActive(): bool
{
    $path = __DIR__ . '/../files/runner.lock';
    if (!is_file($path)) return false;
    $handle = @fopen($path, 'r');
    if (!$handle) return true;
    $active = !flock($handle, LOCK_SH | LOCK_NB);
    fclose($handle);
    return $active;
}

function etbPaused(PDO $db, string $game): bool
{
    $q = $db->prepare('SELECT 1 FROM monitor_pause WHERE game_number=?');
    $q->execute([$game]);
    return (bool)$q->fetchColumn();
}

function etbGameClock(PDO $db, string $game, string $action, int $now): void
{
    if ($action === 'start') {
        $db->prepare('INSERT INTO game_clock(game_number,started_at) VALUES(?,?)
            ON CONFLICT(game_number) DO UPDATE SET stopped_at=NULL
            WHERE finished=0 AND stopped_at IS NOT NULL')->execute([$game,$now]);
    } elseif ($action === 'finish' || $action === 'stop') {
        $db->prepare('UPDATE game_clock SET stopped_at=max(started_at,?),finished=?
            WHERE game_number=? AND finished=0 AND (stopped_at IS NULL OR CAST(? AS INTEGER)=1)')
            ->execute([$now,(int)($action === 'finish'),$game,(int)($action === 'finish')]);
    }
}

function etbMonitorSnapshot(PDO $db, string $game, array $data, string $source): void
{
    $db->beginTransaction();
    try {
        $now = time();
        if (!etbPaused($db,$game)) {
            if ($data['state'] === 0) etbGameClock($db,$game,'start',$now);
            if (in_array($data['state'], [6,17], true)) etbGameClock($db,$game,'finish',$now);
            $db->prepare('INSERT OR REPLACE INTO monitor_state(game_number,observed_at,source,payload)
                VALUES(?,?,?,?)')->execute([$game,$now,$source,json_encode($data,JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)]);
        }
        $db->commit();
    } finally {
        if ($db->inTransaction()) $db->rollBack();
    }
}
