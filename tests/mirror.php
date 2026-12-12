<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../function/mirror.php';
$base = 'https://game.example.org/';
$url = $base . 'level';
foreach ([301, 302, 303, 307, 308] as $status) {
    $result = mirrorPage($base, $url, fn($target) => $target === $url
        ? [$status, $base . 'play', 'Object moved'] : [200, '', 'level']);
    if ($result !== [$base . 'play', 'level']) {
        throw new RuntimeException('Unexpected page');
    }
}
foreach ([
    [302, $base . 'Login.aspx?ReturnUrl=%2F', ''],
    [302, 'https://other.example.org/', ''],
    [302, 'http://game.example.org/', ''],
    [302, $url, ''],
    [302, '', ''],
    [403, '', ''],
    [200, '', ''],
] as $reply) {
    $calls = 0;
    try {
        mirrorPage($base, $url, function () use (&$calls, $reply) {
            ++$calls;
            return $reply;
        });
        throw new LogicException('Expected refusal');
    } catch (RuntimeException $error) {
        if ($calls !== 1) {
            throw new LogicException('Unexpected additional request');
        }
    }
}
echo "Mirror OK: 12\n";
