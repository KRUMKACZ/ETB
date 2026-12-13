<?php
require_once __DIR__ . '/../function/panelSettings.php';
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelDatabase.php';
require_once __DIR__ . '/../function/panelAudit.php';
require_once __DIR__ . '/../function/panelRecords.php';
$table = is_string($_POST['table'] ?? null) && isset(etbTables()[$_POST['table']]) ? $_POST['table'] : 'statistics';
header('Cache-Control: no-store');
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !etbCheckToken()) {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../function/panelStatistics.php';
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$number = static fn($value) => number_format((float)$value, 0, ',', ' ');
$size = static fn($bytes) => number_format($bytes / 1048576, 2, ',', ' ') . ' МиБ';
$valid = false;
$ready = false;
$details = $buttons = $backups = [];
$notice = 'Выберите таблицу и раскройте нужную запись.';
$page = max(1, (int)($_POST['page'] ?? 1));
$game = max(0, (int)($_POST['game'] ?? 0));
set_error_handler(static function ($level, $message) {
    if (error_reporting() & $level) throw new ErrorException($message, 0, $level);
    return true;
});
try {
    $store = new EtbDatabase();
    $details = ['Файл базы' => $store->file, 'Окружение' => $store->environment,
        'SQLite' => (new PDO('sqlite::memory:'))->query('SELECT sqlite_version()')->fetchColumn()];
    $install = in_array($action, ['init','migrate'], true);
    if ($install) $store->migrate($action === 'init');
    if (!is_file($store->file)) {
        $notice = 'База ещё не создана. При создании импортируем журнал входов и статистику игр.';
        $buttons['init'] = 'Создать базу';
    } else {
        $db = $store->connect();
        $version = (int)$db->query('PRAGMA user_version')->fetchColumn();
        $details['Версия схемы'] = $version;
        $details['Журнал SQLite'] = strtoupper($db->query('PRAGMA journal_mode')->fetchColumn());
        if ($version < 8) {
            $buttons['migrate'] = 'Обновить схему до версии 8';
            $notice = 'Обновление создаст резервную копию. Затем заново создайте cookies Encounter.' . ($version < 4 ? ' Также удалим пять повреждённых журналов и старые текстовые входы.' : '');
        } else {
            $buttons = ['check'=>'Проверить базу','optimize'=>'Оптимизировать','import-stats'=>'Импортировать статистику','import-auth'=>'Импортировать журнал'];
        }
        $buttons['backup'] = 'Создать копию';
        if ($action === 'save' && $version === 8) {
            etbChangeRecord($store,$db,$_POST);
            $notice = 'Изменения сохранены. Резервная копия создана.';
        }
        if ($install || $action === 'import-auth') {
            $stats = etbImportAudit($db);
            $notice = sprintf('Добавлено %d, уже в базе %d, некорректных строк %d.', ...array_values($stats));
        }
        if ($install || $action === 'import-stats') {
            $report = etbImportStatistics($db);
            $notice = ($install ? 'Журнал входов. ' . $notice . ' ' : '') .
                'Новых циклов — ' . $number($report['cycles']) . ', отметок — ' . $report['marks'] .
                '. Некорректных строк в файлах — ' . $report['rejected'] . '. Конфликтов — ' . $report['conflicts'] . '.';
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
        clearstatcache();
        $details['Размер'] = $size(filesize($store->file));
        $details['Каталог копий'] = $backupDir;
        if ($version === 8) {
            $legacy = dirname($store->file) . '/legacy-data.txt';
            if ($action === 'import-settings') {
                etbImportSettings($store);
                $notice = 'Настройки перенесены. Удалите legacy-data.txt и обновите страницу панели.';
            }
            $current = etbSettings($db);
            $details['Текущая игра'] = $current['game_number'] ?? 'Не настроена';
            if (!$current && is_file($legacy)) $buttons['import-settings'] = 'Импортировать настройки игры';
            [$state,$counts,$info] = etbDatabaseOverview($db);
            if ($action === 'clean-state') {
                $store->check();
                $removed = etbObsoleteFiles((bool)$state['verified_at'],true);
                $notice = 'Удалено устаревших файлов — '.$removed.'.';
            }
            $obsolete = etbObsoleteFiles((bool)$state['verified_at']);
            if (in_array($table,['auth_logs','admin'],true)) $game = 0;
            [$records,$page,$pages,$total] = etbRecordList($db,$table,$game,$page);
            $ready = true;
        }
    }
    $valid = true;
} catch (Throwable $e) {
    $notice = $e instanceof InvalidArgumentException ? 'Проверьте значения и обновите список. Запись могла измениться.' : 'Операцию не удалось завершить. Проверьте права на каталоги и доступность SQLite. Повторный импорт продолжится с сохранённых файлов.';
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
<div class="et-db">
    <section class="et-section">
        <div class="db-heading"><h2>SQLite · <?= $escape($details['Размер'] ?? '') ?></h2><small>Схема <?= (int)($version ?? 0) ?></small></div>
        <p role="status" class="<?= $valid ? 'is-good' : 'is-bad' ?>"><?= $escape($notice) ?></p>
        <?php if ($ready): ?>
            <div class="db-summary">
                <div>Игра<strong><?= $escape($state['game_number'] ?? '—') ?></strong></div>
                <div>Уровень<strong><?= $escape(!$state['game_number'] ? '—' : ($state['reset_pending'] ? $state['initial_level'] : $state['level_number'])) ?></strong></div>
                <div>Задания<strong><?= $number($counts['tasks']) ?></strong></div>
                <div>Циклы<strong><?= $number($counts['cycles']) ?></strong></div>
            </div>
            <div class="db-status">
                <b><?= $state['verified_at'] ? 'Сессия сохранена' : 'Нет сессии Encounter' ?></b>
                <span><?= $escape($info['Фоновый процесс']) ?> · runner</span>
                <span>Коды · <?= $escape($info['Отправка кодов']) ?></span>
            </div>
            <details><summary>Игра, процессы и входы</summary>
                <?php foreach ($info as $key=>$value): ?><div class="db-line"><span><?= $escape($key) ?></span><b><?= $escape($value) ?></b></div><?php endforeach ?>
            </details>
        <?php endif ?>
        <div class="db-controls"><?php foreach ($buttons as $key=>$label) if (!in_array($key,['optimize','import-auth','import-stats'],true)) $form($key,$label); ?></div>
        <details><summary>Параметры подключения</summary>
            <?php foreach ($details as $key => $value): ?><div class="db-line"><span><?= $key ?></span><b><?= $escape($value) ?></b></div><?php endforeach; ?>
        </details>
    </section>
    <?php if ($ready): ?>
    <?php require __DIR__ . '/records.php'; ?>
    <details class="et-section db-maintenance"><summary>Обслуживание и импорт</summary>
        <div class="db-controls"><?php foreach (['optimize','import-stats','import-auth'] as $key) $form($key,$buttons[$key]); ?></div>
        <?php if ($obsolete): ?>
            <p>Остановите старые процессы перед очисткой. Будут удалены устаревшие файлы состояния, блокировки и счётчики. Старый файл cookies удаляется только после сохранения сессии в SQLite.</p>
            <div class="db-controls"><?php $form('clean-state','Удалить устаревшие файлы · '.$obsolete); ?></div>
        <?php endif ?>
    </details>
    <?php if (is_file(ETB_AUDIT_FILE)): ?>
        <section class="et-section"><h2>Старый журнал входов</h2>
            <p>Перенесём записи нового формата, сверим их с копией и удалим auth_log.txt. Старые текстовые строки будут отброшены.</p>
            <div class="db-controls"><?php $form('clean-auth','Проверить и удалить старый файл'); ?></div>
        </section>
    <?php endif; ?>
    <?php endif; ?>
    <?php if ($backups): ?>
        <details class="et-section"><summary>Последние резервные копии</summary>
            <?php foreach (array_slice($backups,0,5) as $path): ?>
                <div class="db-line"><span><?= $escape(basename($path)) ?></span><b><?= $size(filesize($path)) ?></b></div>
            <?php endforeach; ?>
        </details>
    <?php endif; ?>
</div>
