<?php
// Запускать тем же CLI и от того же пользователя, что и runner. Не читает значения секретов.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$failures = 0;
function etbCheck($label, $success)
{
    global $failures;
    echo ($success ? '[OK] ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$success) {
        ++$failures;
    }
}
echo PHP_BINARY . ' / PHP ' . PHP_VERSION . PHP_EOL;
etbCheck('PHP 8.4 CLI (64-bit)', PHP_VERSION_ID >= 80400 && PHP_VERSION_ID < 80500 && PHP_INT_SIZE >= 8);
foreach (['dom', 'mbstring', 'curl', 'json', 'ctype', 'session', 'zlib', 'pdo_sqlite', 'sqlite3', 'openssl'] as $name) {
    etbCheck($name, extension_loaded($name));
}
foreach (['flock', 'usleep', 'set_time_limit', 'curl_init', 'mb_strtolower'] as $name) {
    etbCheck($name, function_exists($name));
}
if (!in_array('--runtime-only', $argv, true)) {
    foreach (['config/telegramConfig.php', 'config/brauserConfig.php',
        'files/cookies.txt'] as $path) {
        etbCheck('read ' . $path, is_file("$root/$path") && is_readable("$root/$path"));
    }
    require_once __DIR__ . '/../function/panelAuth.php';
    require_once __DIR__ . '/../function/panelSettings.php';
    etbCheck('SQLite game settings', etbCurrentSettings() !== null);
    try {
        (new EtbDatabase())->check();
        $healthy = true;
    } catch (Throwable) {
        $healthy = false;
    }
    etbCheck('SQLite integrity and schema 7', $healthy);
    try {
        $db = (new EtbDatabase())->connect();
        $ready = (bool)$db->query('SELECT session_key FROM admin LIMIT 1')->fetchColumn();
    } catch (Throwable) {
        $ready = false;
    }
    etbCheck('SQLite panel users', $ready);
    foreach (['files', 'files/logFiles', 'files/logFiles/gamesLog'] as $path) {
        etbCheck('write ' . $path, is_dir("$root/$path") && is_writable("$root/$path"));
    }
    foreach (['cookies.txt', 'monitor.lock', 'runner.lock'] as $name) {
        $path = "$root/files/$name";
        etbCheck('write files/' . $name, !file_exists($path) || (is_file($path) && is_writable($path)));
    }
}
exit($failures ? 1 : 0);
