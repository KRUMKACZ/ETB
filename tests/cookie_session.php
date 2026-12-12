<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../function/cookieSession.php';
$dir = $argv[1];
$target = "$dir/cookies.txt";
$factory = static function () {
    $client = etbCookieClient([]);
    curl_setopt($client, CURLOPT_CONNECT_TO, ['localhost:443:127.0.0.1:18443']);
    return $client;
};
function cookieAssert(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Session test failed at ' . debug_backtrace()[0]['line']);
    }
}
file_put_contents($target, 'previous');
foreach (['denied' => 0, 'external' => 0, 'missing' => 1, 'logout' => 0, 'bad' => 0, 'unknown' => 3, 'good' => 5] as $mode => $step) {
    $preview = '';
    $report = etbCreateSession([$mode, 'demo', '', 'https://localhost/'], $target, $factory, $preview);
    if ($mode === 'bad') cookieAssert(str_contains($preview, 'password'));
    cookieAssert($report['step'] === $step);
    cookieAssert(!str_contains(json_encode($report), 'fixture-'));
    cookieAssert(!glob("$dir/etb-session-*"));
    if ($mode !== 'good') {
        cookieAssert(file_get_contents($target) === 'previous');
    }
}
cookieAssert($report['http'] === [302, 302, 200, 200]);
cookieAssert(str_contains(file_get_contents($target), 'fixture-good'));
cookieAssert(etbCreateSession(['good', 'demo', '', 'https://localhost/'], $dir, $factory)['step'] === 0);
cookieAssert(etbLogoutLink('https://tech.en.cx/Login.aspx?action=logout'));
cookieAssert(!etbLogoutLink('/Login.aspx?returnUrl=logout'));
echo "Cookie session OK\n";
