<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../function/panelMonitor.php';
set_time_limit(0);
$runner = null;
register_shutdown_function(static function () use (&$runner) { $runner?->release(); });
while (true) {
    try {
        if (!$runner) {
            $db = etbMonitorDb();
            if (!$db) throw new RuntimeException('Проверьте схему SQLite.');
            $runner = EtbLease::acquire($db, 'runner');
            if (!$runner) {
                sleep(3);
                continue;
            }
        }
        EtbLease::heartbeat();
        include __DIR__ . '/main.php';
    } catch (Throwable $error) {
        $runner?->release();
        $runner = null;
        error_log('ETB monitor: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
    }
    usleep(1500000);
}
