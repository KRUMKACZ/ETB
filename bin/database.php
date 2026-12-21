<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../bin/legacyImport.php';
require_once __DIR__ . '/../function/panelDatabase.php';
require_once __DIR__ . '/../function/panelAudit.php';
require_once __DIR__ . '/../function/panelStatistics.php';
umask(0077);
try {
    $store = new EtbDatabase();
    $action = $argv[1] ?? 'status';
    switch ($action) {
        case 'init':
        case 'migrate':
            $store->migrate($action === 'init');
            $store->check();
            break;
        case 'import-settings':
            $store->check();
            etbImportSettings($store);
            echo "Settings imported\n";
            break;
        case 'import-auth':
            $store->check();
            echo json_encode(etbImportAudit($store->connect()), JSON_THROW_ON_ERROR), PHP_EOL;
            break;
        case 'import-stats':
            $store->check();
            echo json_encode(etbImportStatistics($store->connect()), JSON_THROW_ON_ERROR), PHP_EOL;
            break;
        case 'clean-auth':
            $store->check();
            if (!etbCleanAudit($store)) throw new RuntimeException('Audit log not removed');
            echo "Audit file removed\n";
            break;
        case 'check':
            $store->check();
            echo "Integrity OK\n";
            break;
        case 'backup':
            echo $store->backup(), PHP_EOL;
            break;
        case 'status':
            break;
        default:
            throw new InvalidArgumentException('Usage: php bin/database.php init|migrate|check|backup|import-settings|import-auth|import-stats|clean-auth|status');
    }
    echo $store->environment, ' ', $store->file, PHP_EOL;
    $db = $store->connect();
    echo 'SQLite ', $db->query('SELECT sqlite_version()')->fetchColumn(),
         ' schema ', $db->query('PRAGMA user_version')->fetchColumn(),
         ' journal ', $db->query('PRAGMA journal_mode')->fetchColumn(), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
