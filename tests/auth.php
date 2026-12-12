<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../function/panelAuth.php';
set_error_handler(static function ($code, $message) {
    throw new RuntimeException($message);
});
$n = 0;
function checkAuth(bool $ok): void
{
    global $n;
    if (!$ok) {
        throw new RuntimeException('Check failed at line ' . debug_backtrace()[0]['line']);
    }
    ++$n;
}
$path = tempnam(sys_get_temp_dir(), 'etb-auth-');
$rate = $path . '.rate';
try {
    $fixture = "one:тест:123\r\ntwo:test-two\r\n";
    file_put_contents($path, $fixture);
    checkAuth(!etbAuthenticate($path, 'one', 'bad'));
    checkAuth(file_get_contents($path) === $fixture);
    checkAuth(etbAuthenticate($path, 'one', 'тест:123'));
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    $hash = explode(':', $lines[0], 2)[1];
    checkAuth(etbIsHash($hash));
    checkAuth(!str_contains($hash, 'тест'));
    checkAuth($lines[1] === 'two:test-two');
    checkAuth(!etbAuthenticate($path, 'one', $hash));
    checkAuth(etbAuthenticate($path, 'one', 'тест:123'));
    checkAuth(etbAuthenticate($path, 'two', 'test-two'));
    checkAuth(!etbAuthenticate($path, '', ''));
    checkAuth(!etbAuthenticate($path, 'one', "x\0x"));
    checkAuth(!etbAuthenticate($path, 'missing', 'test-two'));
    for ($i = 0; $i < 5; $i++) {
        checkAuth(etbAttempt($rate, fn() => false, 100 + $i) === 401);
    }
    checkAuth(etbAttempt($rate, fn() => true, 105) === 429);
    checkAuth(etbAttempt($rate, fn() => true, 400) === 200);
    checkAuth(file_get_contents($rate) === '[]');
    echo "Auth OK: $n\n";
} finally {
    foreach ([$path, $path . '.lock', $rate] as $file) {
        if (is_file($file)) unlink($file);
    }
}
