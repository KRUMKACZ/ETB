<?php
if (PHP_SAPI !== 'cli') {
    return;
}
error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$count = 0;
function verify(bool $ok): void
{
    global $count;
    if (!$ok) {
        throw new RuntimeException('Failed at line ' . debug_backtrace()[0]['line']);
    }
    ++$count;
}
function requestToTelegram(array $data): bool
{
    global $last;
    $last = $data['text'];
    return true;
}
$root = dirname(__DIR__);
require_once $root . '/config/brauserConfig.example.php';
$probe = curl_init();
verify(is_array(HEADER_BRAUSER) && curl_setopt($probe, CURLOPT_HTTPHEADER, HEADER_BRAUSER));
verify(is_string(HEADER_CODE_SEND) && curl_setopt($probe, CURLOPT_USERAGENT, HEADER_CODE_SEND));
verify(in_array('User-Agent: ' . HEADER_CODE_SEND, HEADER_BRAUSER, true));
unset($probe);

// Только тестовая строка. Запросы к Telegram не выполняются.
putenv('ETB_BOT_TOKEN=mock-test-token');
require_once $root . '/config/telegramConfig.example.php';
require_once $root . '/function/command.php';
verify(BOT_TOKEN === 'mock-test-token');
verify(API_URL === 'https://api.telegram.org/botmock-test-token/');
verify(in_array('/help@newentelebot', commands(), true));
foreach (glob($root . '/classes/*.php') as $path) {
    require_once $path;
}
require_once $root . '/function/statistics.php';
require_once $root . '/function/sectorsCount.php';
require_once $root . '/function/sectorsOpenCount.php';
require_once $root . '/script/curl.php';

foreach (['https://example.invalid', 'https://example.invalid/'] as $host) {
    $client = curl::app($host);
    $makeUrl = new ReflectionMethod($client, 'make_url');
    if (PHP_VERSION_ID < 80100) {
        $makeUrl->setAccessible(true);
    }
    foreach (['Login.aspx', '/Login.aspx', '//Login.aspx'] as $path) {
        verify($makeUrl->invoke($client, $path) === 'https://example.invalid/Login.aspx');
    }
}

$alphabet = new alfabet(1);
$alphabet->numAlf('1 0 34');
verify(str_contains($last, 'A--'));
$alphabet->alfRu('ЯЁ!');
verify(str_contains($last, 'Я'));
$alphabet->alfEn('AZ?');
verify(str_contains($last, 'Z'));
(new elementum(1))->numElementum('1 128 0');
verify(str_contains($last, 'Водород') && substr_count($last, '-') === 2);
(new cesar(1))->cesaRus('Я');
verify(str_contains($last, '0: Я'));
(new cesar(1))->cesar('ABC');
verify(str_contains($last, '1: BCD'));
verify(is_string(sectorsCount(null)));
verify(is_string(sectorsOpenCount(null)));
foreach ([false, '{}', '{"message":{"photo":[]}}'] as $raw) {
    $msg = new jsonTelegram($raw);
    $msg->jsonDecode();
    verify($msg->text === '');
}
$stats = etbStatistics([]);
verify($stats['averageValue'] == 0 && $stats['resultCount'] === 0);
$stats = etbStatistics(['bad', '2.0', '', -1]);
verify($stats['standardDeviation'] == 0 && $stats['frequencyRange_12'] == 100);
$stats = etbStatistics([0.1, 0.3, 0.5]);
verify($stats['standardDeviation'] === 0.2 && $stats['averageValue'] === 0.3);
verify($stats['workingTime_03'] === 1);
$stats = etbStatistics([0.19, 0.2, 1.49, 1.5, 1.99, 2, 'invalid', -1]);
verify($stats['resultCount'] === 6 && abs($stats['totalSeconds'] - 7.37) < 0.00001);
foreach ([1, 1, 0, 0, 0, 0, 0, 0, 0, 1, 2, 1] as $i => $expectedCount) {
    verify($stats[sprintf('workingTime_%02d', $i + 1)] === $expectedCount);
    verify($stats[sprintf('frequencyRange_%02d', $i + 1)] === round(100 * $expectedCount / 6, 2));
}
$times = ['2026-01-01 23:59:58', '2026-01-02 00:00:02', '2026-01-02 00:01:00', '2026-01-02 00:01:30'];
verify(etbMonitoringDuration($times) === 34);
verify(etbMonitoringDuration(array_slice($times, 0, 3)) === null);
verify(etbMonitoringDuration(array_reverse($times)) === null);
verify(etbMonitoringDuration(['invalid', $times[1]]) === null);
$file = tempnam(sys_get_temp_dir(), 'ETB');
try {
    $writer = new fWriteDb($file);
    $writer->write('abc');
    new fWriteDb($file);
    verify(file_get_contents($file) === 'abc');
    $writer->writeArray([' foo ', 'bar']);
    $reader = new fReadFile($file);
    $reader->read();
    verify($reader->fReadResult === "foo\r\nbar\r\n");
    (new writeLogFile($file))->write('end');
    verify(str_ends_with(file_get_contents($file), "end\n"));
    $client = curl::app('file://');
    if (in_array('file', curl_version()['protocols'], true) && DIRECTORY_SEPARATOR === '/') {
        verify($client->request($file)['html'] === file_get_contents($file));
    }
} finally {
    unlink($file);
}
ob_start();
include "$root/template/define/sidebar.php";
$sidebar = ob_get_clean();
verify(preg_match_all('~<a\s+[^>]*href="(/[^"]+)"~', $sidebar, $links) > 0);
foreach ($links[1] as $path) {
    verify(is_file($root . $path));
}
foreach (['template/tmp_statistic.php', 'template/tmp_setting-form.php'] as $view) {
    ob_start();
    include "$root/$view";
    verify(strlen(ob_get_clean()) > 0);
}
$_POST = [];
ob_start();
require "$root/script/statistics.php";
$empty = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
verify($empty['resultCount'] === 0 && $empty['duration'] === null);
echo "PHP " . PHP_VERSION . " compatibility OK: $count\n";
