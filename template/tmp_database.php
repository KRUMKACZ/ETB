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
$rows = ['Данные игры' => 'Файлы'];
$notice = 'Данные игры пока сохраняются в файлах. Создание базы их не изменяет.';
$buttons = [];
$valid = false;
set_error_handler(static function ($level, $message) {
    throw new ErrorException($message, 0, $level);
});
try {
    $store = new EtbDatabase();
    $rows['Окружение'] = $store->environment;
    $rows['База'] = $store->file;
    $rows['SQLite в PHP'] = (new PDO('sqlite::memory:'))->query('SELECT sqlite_version()')->fetchColumn();
    if ($action === 'init' || $action === 'migrate') {
        $store->migrate($action === 'init');
    }
    if (!is_file($store->file)) {
        $rows['Состояние'] = 'База ещё не создана';
        $notice = 'Нажмите «Создать базу». Панель создаст таблицы из SQL-файлов и импортирует журнал входов. Исходный файл сохранится.';
        $buttons['init'] = 'Создать базу';
    } else {
        $db = $store->connect();
        $rows['Версия схемы'] = $db->query('PRAGMA user_version')->fetchColumn();
        $rows['Журнал'] = strtoupper($db->query('PRAGMA journal_mode')->fetchColumn());
        $rows['Размер'] = number_format(filesize($store->file) / 1024, 1, ',', ' ') . ' КиБ';
        $buttons = ['check' => 'Проверить базу', 'backup' => 'Создать копию'];
        if ((int)$rows['Версия схемы'] < 2) {
            $buttons = ['migrate' => 'Обновить схему и перенести журнал', 'backup' => 'Создать копию'];
            $notice = 'Для переноса журнала обновите схему. Перед обновлением будет создана резервная копия.';
        } else {
            $buttons['import-auth'] = 'Импортировать журнал';
            $rows['Журнал входов'] = 'SQLite';
            $notice = 'Если база была недоступна, импортируйте новые строки из файла. Повторный импорт не создаёт дубликаты.';
        }
        if (in_array($action, ['init', 'migrate', 'import-auth'], true)) {
            $store->check();
            $stats = etbImportAudit($db);
            $notice = sprintf('Журнал входов в SQLite. Добавлено %d, уже в базе %d, некорректных строк %d. Исходный файл сохранён.',
                $stats['added'], $stats['duplicate'], $stats['invalid']);
        } elseif ($action === 'check') {
            $store->check();
            $notice = 'Схема, целостность базы и связи между таблицами проверены.';
        } elseif ($action === 'backup') {
            $notice = 'Копия проверена и сохранена в backups/' . basename($store->backup());
        }
        $rows['Записей о входах'] = $db->query('SELECT count(*) FROM auth_logs')->fetchColumn();
    }
    $valid = true;
} catch (Throwable $e) {
    $notice = 'Операция не выполнена. Проверьте расширения PHP, путь, права и состояние схемы через bin/database.php check.';
} finally {
    restore_error_handler();
}
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="et-section et-tool et-session" style="overflow-wrap:anywhere">
    <div class="et-session-top"><h2>SQLite</h2></div>
    <p role="status" class="<?= $valid ? 'is-good' : 'is-bad' ?>"><?= $escape($notice) ?></p>
    <ol>
        <?php foreach ($rows as $label => $value): ?>
            <li><span><?= $escape($label) ?></span><b style="min-width:0;white-space:normal"><?= $escape($value) ?></b></li>
        <?php endforeach; ?>
    </ol>
    <div style="display:flex;flex-wrap:wrap;gap:12px">
        <?php foreach ($buttons as $key => $label): ?>
            <form class="et-db-action" action="/template/tmp_database.php" method="post">
                <input type="hidden" name="csrf" value="<?= $escape($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="<?= $key ?>">
                <button class="send_buttom" type="submit"><?= $label ?></button>
            </form>
        <?php endforeach; ?>
    </div>
</section>
