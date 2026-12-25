<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../function/panelWebhook.php';
function expectBot(bool $valid): void
{
    if (!$valid) throw new RuntimeException('Telegram check failed at ' . debug_backtrace()[0]['line']);
}
$url = 'https://demo.example/codesend.php';
foreach (['https://demo.example', 'https://demo.example/', $url] as $input) {
    expectBot(etbWebhookUrl($input) === $url);
}
foreach (['http://demo.example', 'https://demo.example/?url=x', 'https://login@demo.example'] as $bad) {
    expectBot(etbSetWebhook($bad, fn() => throw new RuntimeException())['state'] === 'error');
}
$active = '';
$sets = 0;
$mock = function ($method, $fields) use (&$active, &$sets) {
    if ($method === 'setWebhook') {
        $sets++;
        $active = $fields['url'];
        return ['result' => true, 'ok' => true];
    }
    return ['ok' => true, 'result' => ['url' => $active]];
};
expectBot(etbSetWebhook($url, $mock)['state'] === 'success' && $active === $url);
expectBot(etbSetWebhook($url, $mock)['state'] === 'success' && $sets === 1);
expectBot(etbSetWebhook($url, fn() => null)['state'] === 'warning');
expectBot(etbSetWebhook($url, fn() => ['ok' => false, 'error_code' => 401])['state'] === 'error');

// Запросы к изолированному codesend.php, отправка в Telegram заменена тестовой функцией.
function telegramPost(string $text, int $id = 5500000001, string $type = 'private'): string
{
    $message = ['chat' => ['id' => $id, 'type' => $type], 'message_id' => 12, 'text' => $text,
        'entities' => [['offset' => 0, 'length' => strlen(explode(' ', $text)[0]), 'type' => 'bot_command']]];
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 3,
        'header' => "Content-Type: application/json\r\n", 'content' => json_encode(['update_id' => 1, 'message' => $message])]]);
    $body = file_get_contents('http://127.0.0.1:17808/codesend.php', false, $ctx);
    if ($body === '') return '';
    $reply = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    expectBot($reply['chat_id'] === $id);
    return (string) $reply['text'];
}
$answer = telegramPost('/elem 27 20 49');
expectBot(preg_match('/Co\s+\(Кобальт\)\s+Ca\s+\(Кальций\)\s+In\s+\(Индий\)/u', $answer) === 1);
expectBot(telegramPost("/Elem@DemoBot  27\t20\n49", -101, 'group') === $answer);
expectBot(telegramPost('/elem@OtherBot 27') === '');
expectBot(telegramPost('/elem 27', -999, 'group') === '');
expectBot(telegramPost('/chatId') === '5500000001');
expectBot(str_contains(telegramPost('/help'), '/elem'));
expectBot(str_contains(telegramPost('/alf 1 2 3'), 'ABC'));
expectBot(str_contains(telegramPost('/cesar abc'), 'BCD'));
foreach (['/codesendOn', '/codesendOff', '/codesendBonus', '/opensectors', '/inv 27', '/code'] as $private) {
    expectBot(telegramPost($private) === '');
}
require_once __DIR__ . '/../function/panelSettings.php';
foreach (['on','bonus','off'] as $mode) {
    expectBot(telegramPost('/codesend'.$mode.'@demobot', -101, 'group') !== '');
    expectBot(etbCurrentSettings()['code_mode'] === $mode);
    expectBot(telegramPost('/codesendon', -999, 'group') === '');
    expectBot(etbCurrentSettings()['code_mode'] === $mode);
}
expectBot(telegramPost('/codesendon', -101, 'group') !== '');
foreach (['/loc Минск','/inv 27','/loc@demobot Город','/inv@demobot 27'] as $removed) {
    expectBot(telegramPost($removed, -101, 'group') === '');
}
expectBot(telegramPost('/bodo ..o',-101,'group') === '..o');
echo "Telegram commands and webhook OK\n";
