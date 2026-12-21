<?php
require_once __DIR__ . '/../function/panelAudit.php';
require_once __DIR__ . '/../function/panelSettings.php';
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelDatabase.php';
require_once __DIR__ . '/../function/panelRecords.php';
$table = $_POST['table'] ?? 'task_log';
header('Cache-Control: no-store');
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !etbCheckToken()) {
    http_response_code(403);
    exit;
}
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$number = static fn($value) => number_format((float)$value, 0, ',', ' ');
$valid = false;
$ready = false;
$buttons = $backups = [];
$notice = '';
$page = max(1, (int)($_POST['page'] ?? 1));
$archive = max(0, (int)($_POST['archive'] ?? 0));
set_error_handler(static function ($level, $message) {
    if (error_reporting() & $level) throw new ErrorException($message, 0, $level);
    return true;
});
try {
    $store = new EtbDatabase();
    if (!is_string($table) || !isset(etbTables()[$table]) ||
        !in_array($action, ['', 'view','backup','check','optimize'],true)) {
        throw new InvalidArgumentException();
    }
    $db = $store->connect();
    $buttons = ['check'=>'Проверить базу','optimize'=>'Оптимизировать','backup'=>'Создать копию'];
    if ($action === 'check') {
        $store->check();
        $notice = 'Схема, целостность базы и связи между таблицами проверены.';
    } elseif ($action === 'backup') {
        $notice = 'Проверенная копия сохранена под именем ' . basename($store->backup());
    } elseif ($action === 'optimize') {
        $db->exec('PRAGMA optimize');
        $notice = 'SQLite завершила проверку статистики индексов.';
    }
    $backupDir = dirname($store->file, 2) . '/backups';
    $backups = glob($backupDir . '/*.sqlite') ?: [];
    usort($backups, static fn($a,$b) => filemtime($b) <=> filemtime($a));
    $games = $table === 'task_log' ? etbArchiveGames($db) : [];
    if (!isset($games[$archive])) $archive = array_key_first($games) ?? 0;
    [$records,$page,$pages,$total] = etbRecordList($db,$table,$archive,$page);
    $ready = true;
    $valid = true;
} catch (Throwable $e) {
    $notice = $e instanceof InvalidArgumentException ? 'Этот раздел или действие недоступны.' : 'Операцию не удалось завершить. Проверьте права на каталоги и доступность SQLite.';
    $ready = false;
    error_log('ETB database: ' . get_class($e) . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
} finally {
    restore_error_handler();
}
$form = static function ($key, $label, $params = []) use ($escape) { ?>
    <form class="et-db-action" action="/template/tmp_database.php" method="post">
        <input type="hidden" name="csrf" value="<?= $escape($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="<?= $escape($key) ?>">
        <?php foreach ($params as $name => $value): ?>
            <input type="hidden" name="<?= $escape($name) ?>" value="<?= $escape($value) ?>">
        <?php endforeach; ?>
        <button type="submit"><?= $escape($label) ?></button>
    </form>
<?php }; ?>
<div class="et-db db-archive">
    <section class="et-section db-intro">
        <h2>База данных</h2>
        <?php if ($notice !== ''): ?><p role="status" class="<?= $valid ? 'is-good' : 'is-bad' ?>"><?= $escape($notice) ?></p><?php endif ?>
        <?php if (!$ready): ?>
            <div class="db-controls"><?php foreach ($buttons as $key=>$label) $form($key,$label); ?></div>
        <?php endif ?>
    </section>
    <?php if ($ready): ?>
    <?php require __DIR__ . '/records.php'; ?>
    <details class="et-section db-maintenance"><summary>Обслуживание</summary>
        <div class="db-controls"><?php foreach ($buttons as $key=>$label) $form($key,$label); ?></div>
        <?php if ($backups): ?>
            <p>Последняя резервная копия · <?= $escape(basename($backups[0])) ?></p>
        <?php endif ?>
    </details>
    <?php endif ?>
</div>
