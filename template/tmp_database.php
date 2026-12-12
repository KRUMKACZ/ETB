<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelDatabase.php';
require_once __DIR__ . '/../function/panelAudit.php';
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
$details = $metrics = $buttons = $games = $backups = $issues = [];
$notice = 'Состояние игры и настройки пока хранятся в файлах.';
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
        if ($version < 3) {
            $buttons['migrate'] = 'Обновить схему и импортировать данные';
            $notice = 'Доступна схема 3. Сначала создадим резервную копию, затем перенесём статистику и журнал входов.';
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
        $metrics['Входы и попытки'] = $db->query('SELECT count(*) FROM auth_logs')->fetchColumn();
        if ($version === 3) {
            $ready = true;
            $metrics['Игры'] = $db->query('SELECT count(DISTINCT game_number) FROM statistics')->fetchColumn();
            $metrics['Циклы'] = $db->query('SELECT count(*) FROM statistics')->fetchColumn();
            $pages = max(1, (int)ceil($metrics['Игры'] / 10));
            $page = min($page, $pages);
            $games = $db->query('SELECT game_number, count(*) AS cycles FROM statistics
                GROUP BY game_number ORDER BY game_number DESC LIMIT 10 OFFSET ' . (($page - 1) * 10))->fetchAll(PDO::FETCH_ASSOC);
            if ($game) {
                $query = $db->prepare('SELECT count(*), avg(execution_ms), max(execution_ms), sum(execution_ms)
                    FROM statistics WHERE game_number=?');
                $query->execute([$game]);
                [$count,$avg,$max,$sum] = $query->fetch(PDO::FETCH_NUM);
                $query->closeCursor();
                $duration = etbStatsDuration($db, (string)$game);
            }
            $issues = $db->query('SELECT filename,rejected FROM statistics_imports WHERE rejected>0 ORDER BY filename')->fetchAll(PDO::FETCH_KEY_PAIR);
            $pending = 0;
            $lengths = $db->query('SELECT filename,bytes FROM statistics_imports')->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach (etbStatsFiles() as $file => $_) {
                if (($lengths[basename($file)] ?? -1) != filesize($file)) ++$pending;
            }
        }
        $metrics['Копии'] = count($backups);
    }
    $valid = true;
} catch (Throwable $e) {
    $notice = 'Операцию не удалось завершить. Проверьте права на каталоги и доступность SQLite. Повторный импорт продолжится с сохранённых файлов.';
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
<div class="et-db">
    <section class="et-section">
        <div class="db-heading"><h2>SQLite</h2><small><?= $escape($details['Окружение'] ?? '') ?></small></div>
        <p role="status" class="<?= $valid ? 'is-good' : 'is-bad' ?>"><?= $escape($notice) ?></p>
        <?php if ($metrics): ?>
            <div class="db-summary">
            <?php foreach ($metrics as $label => $value): ?>
                <div><?= $label ?><strong><?= $number($value) ?></strong></div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="db-controls"><?php foreach ($buttons as $key => $label) $form($key,$label); ?></div>
        <details><summary>Параметры подключения</summary>
            <?php foreach ($details as $key => $value): ?><div class="db-line"><span><?= $key ?></span><b><?= $escape($value) ?></b></div><?php endforeach; ?>
        </details>
    </section>
    <?php if ($ready): ?>
    <section class="et-section">
        <div class="db-heading"><h2>Статистика игр</h2><small><?= $page ?> / <?= $pages ?></small></div>
        <?php if ($pending): ?><p>Есть новые или изменённые файлы (<?= $pending ?>). Нажмите «Импортировать статистику».</p><?php endif; ?>
        <?php if ($game && $count): ?>
            <div class="db-profile"><b>Игра №<?= $game ?></b>
                <div>Среднее <?= $number($avg) ?> мс · Максимум <?= $number($max) ?> мс</div>
                <div>Сумма циклов <?= $number($sum / 1000) ?> с · Мониторинг <?= $duration === null ? 'нет полных данных' : $number($duration) . ' с' ?></div>
            </div>
        <?php endif; ?>
        <?php if (!$games): ?><p>Нет завершённых циклов.</p><?php endif; ?>
        <?php foreach ($games as $row): ?>
            <div class="db-line"><b>№<?= (int)$row['game_number'] ?></b><span><?= $number($row['cycles']) ?> циклов</span>
                <?php $form('view','Подробнее',['page'=>$page,'game'=>$row['game_number']]); ?>
            </div>
        <?php endforeach; ?>
        <div class="db-controls">
            <?php if ($page > 1) $form('view','← Назад',['page'=>$page-1]); ?>
            <?php if ($page < $pages) $form('view','Далее →',['page'=>$page+1]); ?>
        </div>
        <?php if ($issues): ?><details><summary>Файлы с ошибками (<?= count($issues) ?>)</summary>
            <?php foreach ($issues as $name=>$bad): ?><div class="db-line"><span><?= $escape($name) ?></span><b><?= (int)$bad ?></b></div><?php endforeach; ?>
        </details><?php endif; ?>
    </section>
    <?php if (is_file(ETB_AUDIT_FILE)): ?>
        <section class="et-section"><h2>Старый журнал входов</h2>
            <p>Сначала импортируем недостающие записи и сверим их с новой резервной копией. Если все строки совпадут, удалим только auth_log.txt. История останется в SQLite.</p>
            <div class="db-controls"><?php $form('clean-auth','Проверить и удалить старый файл'); ?></div>
        </section>
    <?php endif; ?>
    <?php endif; ?>
    <?php if ($backups): ?>
        <section class="et-section"><h2>Последние резервные копии</h2>
            <?php foreach (array_slice($backups,0,5) as $path): ?>
                <div class="db-line"><span><?= $escape(basename($path)) ?></span><b><?= $size(filesize($path)) ?></b></div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
