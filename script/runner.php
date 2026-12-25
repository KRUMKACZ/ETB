<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/main.php';
set_time_limit(0);

// При атомарной замене файла SQLite нельзя продолжать писать в прежний inode.
function etbFileIdentity(string $file): array
{
    clearstatcache(true, $file);
    $info = @stat($file);
    if (!$info) throw new RuntimeException('База мониторинга недоступна.');
    return [$info['dev'], $info['ino'], PHP_OS_FAMILY === 'Windows' ? $info['ctime'] : 0];
}

$runner = null;
$errors = 0;
register_shutdown_function(static function () use (&$runner) { $runner?->release(); });
while (true) {
    $started = hrtime(true);
    try {
        if (!$runner) {
            $file = (new EtbDatabase())->file;
            $identity = etbFileIdentity($file);
            $db = etbMonitorDb();
            if (!$db) throw new RuntimeException('Проверьте схему SQLite.');
            $runner = EtbLease::acquire($db, 'runner');
            if (!$runner) {
                $db = null;
                sleep(3);
                continue;
            }
        }
        if ($identity !== etbFileIdentity($file)) throw new RuntimeException('Файл БД заменён.');
        EtbLease::heartbeat();
        $errors = etbMonitorTick($db) ? 0 : min(4, $errors + 1);
        if ($errors === 1) error_log('ETB: нет корректного ответа Encounter. Увеличен интервал опроса.');
    } catch (Throwable $error) {
        $runner?->release();
        $runner = $db = null;
        $errors = min(4, $errors + 1);
        error_log('ETB monitor: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
    }
    usleep(etbDelayUs(intdiv(hrtime(true) - $started, 1000), $errors));
}
