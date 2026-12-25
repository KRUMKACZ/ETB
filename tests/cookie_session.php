<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../function/cookieSession.php';
$dir = $argv[1];
putenv("ETB_DATA_DIR=$dir/session-storage");
$store = new EtbDatabase();
$store->migrate(true);
$data = ['login'=>'good','password'=>'demo','serverGame'=>'https://localhost/','nomberGame'=>'12',
    'nomberLevel'=>'0','idСhat'=>'-11','idСhatCore'=>'-22','teamId'=>'1'];
etbSaveSettings($store,$data);
$db = $store->connect();
$settings = etbSettings($db) + ['password'=>'demo'];
$factory = static function () {
    $client = etbCookieClient([]);
    curl_setopt($client, CURLOPT_CONNECT_TO, ['localhost:443:127.0.0.1:18443']);
    return $client;
};
function cookieAssert(bool $ok): void
{
    if (!$ok) throw new RuntimeException('Session test failed at ' . debug_backtrace()[0]['line']);
}
$read = static fn() => $db->query('SELECT ciphertext FROM encounter_session')->fetchColumn();
foreach (['good'=>5,'denied'=>0,'external'=>0,'missing'=>1,'logout'=>0,'bad'=>0,'unknown'=>3] as $mode=>$step) {
    $preview = '';
    $report = etbCreateSession(['engine_login'=>$mode]+$settings, $factory, $preview);
    if ($mode === 'bad') cookieAssert(str_contains($preview, 'password'));
    cookieAssert($report['step'] === $step);
    cookieAssert(!str_contains(json_encode($report), 'fixture-'));
    if ($mode === 'good') {
        cookieAssert($report['http'] === [302,302,200,200]);
        $saved = $read();
        cookieAssert($saved && !str_contains($saved, 'fixture-good'));
    } else {
        cookieAssert($read() === $saved);
    }
}
// Сертификат тестового сервера действителен только для localhost.
$wrong = etbCreateSession(['engine_url'=>'https://127.0.0.1/']+$settings, static function () {
    $client = etbCookieClient([]);
    curl_setopt($client, CURLOPT_CONNECT_TO, ['127.0.0.1:443:127.0.0.1:18443']);
    return $client;
});
cookieAssert($wrong['step'] === 0 && str_contains($wrong['error'], 'cURL 60') && $read() === $saved);
$check = $factory();
cookieAssert(etbLoadCookies($check,'https://localhost/'));
curl_setopt($check,CURLOPT_URL,'https://localhost/');
cookieAssert(str_contains(curl_exec($check),'Account'));
cookieAssert(!etbLoadCookies($factory(),'https://other.invalid/'));
cookieAssert(!etbLoadCookies($factory(),'https://localhost/',0));
$lock = EtbLease::acquire($db,'cookies');
cookieAssert(etbCreateSession($settings,$factory)['step'] === 0);
$lock->release();
etbSaveSettings($store,['nomberGame'=>'13']+$data);
cookieAssert(etbCreateSession($settings,$factory)['step'] === 4 && $read() === $saved);
etbSaveSettings($store,['login'=>'another']+$data);
cookieAssert($read() === false);
cookieAssert(etbLogoutLink('https://tech.en.cx/Login.aspx?action=logout'));
cookieAssert(!etbLogoutLink('/Login.aspx?returnUrl=logout'));
// Один клиент между опросами. Смена cookie даже при прежней ревизии сбрасывает соединение.
require_once __DIR__.'/../config/brauserConfig.example.php';
require_once __DIR__.'/../script/autorise.php';
$db->exec("UPDATE settings SET engine_url='https://localhost:18443/'");
$poll = etbSettings($db);
$url = $poll['engine_url'].'poll';
$rev = $poll['revision'];
$save = static fn($value) => etbStoreCookies($store,$db,$poll,["localhost\tFALSE\t/\tTRUE\t0\tstoken\t$value"]);
$save('first');
$first = curl_get($url,$db,$rev);
cookieAssert(is_string($first) && str_ends_with($first,'|stoken=first'));
cookieAssert(curl_get($url,$db,$rev) === $first);
$save('second');
$second = curl_get($url,$db,$rev);
cookieAssert(is_string($second) && str_ends_with($second,'|stoken=second'));
cookieAssert(explode('|',$first)[0] !== explode('|',$second)[0]);
cookieAssert(curl_get($url,$db,$rev-1) === false);
$db->exec('DELETE FROM encounter_session');
cookieAssert(curl_get($url,$db,$rev) === false);
echo "SQLite cookie session OK\n";
