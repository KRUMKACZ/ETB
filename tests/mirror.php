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

require_once __DIR__ . '/../function/mirrorView.php';
function mirrorCheck(bool $ok): void
{
    if (!$ok) {
        throw new LogicException('Mirror rendering failed at ' . debug_backtrace()[0]['line']);
    }
}
$sample = <<<'HTML'
<html><head><link rel="stylesheet" href="//static.example.org/theme.css">
<style>.marker{background:url(../image.png)}</style><script>doSomething()</script></head>
<body>Привет!<img src="/images/a.png"><img data-src="http://cdn.example.org/p.jpg">
<a href="../stats?a=1&amp;b=2#row" target="_blank">stats</a>
<a href="?level=3">next</a><a href="#here">anchor</a>
<a href="https://other.example.org/">external</a>
<a href="javascript:void(0)">js</a><a href="/Logout.aspx">out</a>
<form action="/post"><input type="hidden" value="skip"></form></body></html>
HTML;
$pages = [];
$endpoint = 'http://etb/script/mirror.php';
$view = mirrorRender($sample, $base . 'levels/current?level=2', $endpoint, $pages);
mirrorCheck(str_contains($view, 'https://static.example.org/theme.css'));
mirrorCheck(str_contains($view, 'https://game.example.org/images/a.png'));
mirrorCheck(str_contains($view, 'https://cdn.example.org/p.jpg'));
mirrorCheck(str_contains($view, '<base href="https://game.example.org/levels/current?level=2"'));
mirrorCheck(count($pages) === 2);
mirrorCheck(str_contains($view, $endpoint . '?page=' . array_key_first($pages) . '#row'));
mirrorCheck(mirrorDestination($pages, array_key_first($pages), $url) === $base . 'stats?a=1&b=2');
mirrorCheck(end($pages) === $base . 'levels/current?level=3');
mirrorCheck(str_contains($view, $endpoint . '#here'));
mirrorCheck(!preg_match('~<script|javascript:|other.example|Logout|value="skip"|action="/post"~i', $view));
mirrorCheck(str_contains(html_entity_decode($view, ENT_QUOTES, 'UTF-8'), 'Привет!'));
try {
    mirrorDestination($pages, 'https://other.example.org', $url);
    throw new LogicException('Arbitrary destination accepted');
} catch (RuntimeException $error) {
    mirrorCheck($error->getMessage() !== '');
}
echo "Mirror rendering OK: 12\n";
