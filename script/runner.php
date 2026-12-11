<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    return;
}
set_time_limit(0);
$runnerLock = fopen(__DIR__ . '/../files/runner.lock', 'c');
if (!$runnerLock || !flock($runnerLock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "ETB: runner.lock unavailable or already held.\n");
    exit(1);
}

while (true) {
    try {
        include __DIR__ . '/main.php';
    } catch (Throwable $error) {
        error_log('ETB monitor: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
    }
    usleep(1500000);
}
