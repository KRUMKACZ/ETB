<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelMonitor.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !etbCheckToken()) {
    http_response_code(403);
    exit;
}
$db = etbMonitorDb();
$game = $db ? (string)(etbSettings($db)['game_number'] ?? '') : '';
$action = $_POST['mode'] ?? 'read';
if (!$db || !$game) {
    echo json_encode(['error'=>!$db ? 'Проверьте подключение и обновите схему базы до версии 10.' : 'Сохраните номер игры в настройках.']);
    exit;
}
if ($action !== 'read' && ($_POST['game'] ?? '') !== $game) {
    http_response_code(409);
    exit;
}
if (in_array($action, ['pause','resume'],true)) {
    $db->beginTransaction();
    if ($action === 'pause') {
        $db->prepare('INSERT OR IGNORE INTO monitor_pause VALUES(?)')->execute([$game]);
        etbGameClock($db,$game,'stop',time());
    } else {
        $db->prepare('DELETE FROM monitor_pause WHERE game_number=?')->execute([$game]);
    }
    $db->commit();
}
if ($action === 'tick' && !etbRunnerActive($db) && !etbPaused($db,$game)) {
    define('ETB_BROWSER_TICK',true);
    ob_start();
    try {
        require_once __DIR__ . '/main.php';
        $failed = !etbMonitorTick($db);
    } finally {
        ob_end_clean();
    }
}
$stmt = $db->prepare('SELECT * FROM monitor_state WHERE game_number=?');
$stmt->execute([$game]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$stmt = $db->prepare('SELECT started_at,stopped_at,finished FROM game_clock WHERE game_number=?');
$stmt->execute([$game]);
echo json_encode(['game'=>$game,'failed'=>$failed ?? false,'runner'=>etbRunnerActive($db),'paused'=>etbPaused($db,$game),
    'clock'=>$stmt->fetch(PDO::FETCH_ASSOC) ?: null, 'now'=>time(),
    'seen'=>$row ? (int)$row['observed_at'] : null, 'source'=>$row['source'] ?? null,
    'data'=>$row ? json_decode($row['payload'],true) : null], JSON_THROW_ON_ERROR);
