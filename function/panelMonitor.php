<?php
require_once __DIR__ . '/panelLocks.php';
require_once __DIR__ . '/panelDelivery.php';
require_once __DIR__ . '/panelSettings.php';
require_once __DIR__ . '/panelStatistics.php';

function etbMonitorDb(): ?PDO
{
    return etbStatsDb(10);
}

// Интервал между началами циклов. Не догоняем пропущенные опросы серией запросов.
function etbDelayUs(int $elapsedUs, int $errors): int
{
    $pause = min(15000000, 1500000 * (1 << min(4, max(0, $errors))));
    return $errors > 0 ? $pause : max(100000, $pause - $elapsedUs);
}

function etbMonitorCurrent(PDO $db, int $revision): bool
{
    $q = $db->prepare('SELECT 1 FROM settings s WHERE s.id=1 AND s.revision=?
        AND NOT EXISTS (SELECT 1 FROM monitor_pause p WHERE p.game_number=s.game_number)');
    $q->execute([$revision]);
    return (bool)$q->fetchColumn();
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
                pending_header=NULL,task_hash=NULL,task_parts=NULL,legacy_hint=0,legacy_message=0 WHERE id=1')->execute([$settings['initial_level']]);
            $db->commit();
        } finally {
            if ($db->inTransaction()) $db->rollBack();
        }
    }
    return new EtbDelivery($db, $settings['revision']);
}

function etbRunnerActive(PDO $db): bool
{
    $q = $db->prepare("SELECT 1 FROM process_locks WHERE name='runner' AND expires_at>?");
    $q->execute([time()]);
    return (bool)$q->fetchColumn();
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
