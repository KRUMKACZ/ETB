<?php
require_once __DIR__ . '/../function/panelSettings.php';
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelDatabase.php';
require_once __DIR__ . '/../function/panelAudit.php';
require_once __DIR__ . '/../function/panelRecords.php';
$table = $_POST['table'] ?? 'task_log';
header('Cache-Control: no-store');
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !etbCheckToken()) {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../function/panelStatistics.php';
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
        !in_array($action, ['', 'view','init','migrate','backup','check','optimize','import-auth',
            'import-stats','import-settings','clean-auth','clean-state'],true)) {
        throw new InvalidArgumentException();
    }
    $install = in_array($action, ['init','migrate'], true);
    if ($install) $store->migrate($action === 'init');
    if (!is_file($store->file)) {
        $notice = 'База ещё не создана. При создании импортируем журнал входов и статистику игр.';
        $buttons['init'] = 'Создать базу';
    } else {
        $db = $store->connect();
        $version = (int)$db->query('PRAGMA user_version')->fetchColumn();
        if ($version < 8) {
            $buttons['migrate'] = 'Обновить схему до версии 8';
            $notice = 'Обновление создаст резервную копию. Затем заново создайте cookies Encounter.' . ($version < 4 ? ' Также удалим пять повреждённых журналов и старые текстовые входы.' : '');
        } else {
            $buttons = ['check'=>'Проверить базу','optimize'=>'Оптимизировать','import-stats'=>'Импортировать статистику','import-auth'=>'Импортировать журнал'];
        }
        $buttons['backup'] = 'Создать копию';
        if ($install || $action === 'import-auth') {
            $stats = etbImportAudit($db);
            $notice = sprintf('Добавлено %d, уже в базе %d, некорректных строк %d.', ...array_values($stats));
        }
        if ($install || $action === 'import-stats') {
            $report = etbImportStatistics($db);
            $notice = ($install ? $notice . ' ' : '') . ($report['rejected'] || $report['conflicts']
                ? 'Импорт статистики завершён с пропусками. Проверьте исходные файлы.' : 'Статистика импортирована.');
        } elseif ($action === 'check') {
            $store->check();
            $notice = 'Схема, целостность базы и связи между таблицами проверены.';
        } elseif ($action === 'backup') {
            $notice = 'Проверенная копия сохранена под именем ' . basename($store->backup());
        } elseif ($action === 'optimize') {
            $db->exec('PRAGMA optimize');
            $notice = 'SQLite завершила проверку статистики индексов.';
        } elseif ($action === 'clean-auth') {
            $store->check();
            if (!etbCleanAudit($store)) throw new RuntimeException('Cleanup not verified');
            $notice = 'Содержимое журнала сверено с резервной копией. Старый auth_log.txt удалён.';
        }
        $backupDir = dirname($store->file, 2) . '/backups';
        $backups = glob($backupDir . '/*.sqlite') ?: [];
        usort($backups, static fn($a,$b) => filemtime($b) <=> filemtime($a));
        if ($version === 8) {
            $legacy = dirname($store->file) . '/legacy-data.txt';
            if ($action === 'import-settings') {
                etbImportSettings($store);
                $notice = 'Настройки перенесены. Удалите legacy-data.txt и обновите страницу панели.';
            }
            $current = etbSettings($db);
            if (!$current && is_file($legacy)) $buttons['import-settings'] = 'Импортировать настройки игры';
            $sessionSaved = (bool)$db->query('SELECT EXISTS(SELECT 1 FROM encounter_session WHERE id=1)')->fetchColumn();
            if ($action === 'clean-state') {
                $store->check();
                $removed = etbObsoleteFiles($sessionSaved,true);
                $notice = 'Удалено устаревших файлов — '.$removed.'.';
            }
            $obsolete = etbObsoleteFiles($sessionSaved);
            $games = $table === 'task_log' ? etbArchiveGames($db) : [];
            if (!isset($games[$archive])) $archive = array_key_first($games) ?? 0;
            [$records,$page,$pages,$total] = etbRecordList($db,$table,$archive,$page);
            $ready = true;
        }
    }
    $valid = true;
} catch (Throwable $e) {
    $notice = $e instanceof InvalidArgumentException ? 'Этот раздел или действие недоступны.' : 'Операцию не удалось завершить. Проверьте права на каталоги и доступность SQLite. Повторный импорт продолжится с сохранённых файлов.';
    $ready = false;
    error_log('ETB database: ' . get_class($e) . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
} finally {
    restore_error_handler();
}
$form = static function ($key, $label, $params = []) use ($escape) { ?>
    <form class="et-db-action" <?= $key === 'clean-state' ? 'data-confirm="Удалить старые файлы состояния, счётчики входа и заменённые cookies? Убедитесь, что старый runner остановлен."' : '' ?> action="/template/tmp_database.php" method="post">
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
    <details class="et-section db-maintenance"><summary>Обслуживание и импорт</summary>
        <div class="db-controls"><?php foreach ($buttons as $key=>$label) $form($key,$label); ?></div>
        <?php if ($obsolete): ?>
            <p>Остановите старые процессы перед очисткой. Будут удалены устаревшие файлы состояния, блокировки и счётчики. Старый файл cookies удаляется только после сохранения сессии в SQLite.</p>
            <div class="db-controls"><?php $form('clean-state','Удалить устаревшие файлы · '.$obsolete); ?></div>
        <?php endif ?>
        <?php if (is_file(ETB_AUDIT_FILE)): ?>
            <p>Перенесём записи нового формата, сверим их с копией и удалим auth_log.txt. Старые текстовые строки будут отброшены.</p>
            <div class="db-controls"><?php $form('clean-auth','Проверить и удалить старый файл'); ?></div>
        <?php endif ?>
        <?php if ($backups): ?>
            <p>Последняя резервная копия · <?= $escape(basename($backups[0])) ?></p>
        <?php endif ?>
    </details>
    <?php endif ?>
</div>
