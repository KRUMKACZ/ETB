<?php
if (PHP_SAPI !== 'cli') {
    return;
}
require_once __DIR__ . '/../classes/jsonParser.class.php';
require_once __DIR__ . '/../function/sendUserBonusCode.php';
set_error_handler(function ($severity, $message) {
    throw new RuntimeException($message);
});
$count = 0;
function check($ok)
{
    global $count;
    if (!$ok) {
        throw new RuntimeException('Failed at line ' . debug_backtrace()[0]['line']);
    }
    $count++;
}
function curl_get($url)
{
    global $queue;
    return array_shift($queue);
}
function requestToTelegram($data,$method='sendMessage')
{
    return sendInChat($data['chat_id'],$data['text']);
}
function sendInChat($chat, $text)
{
    global $sent, $ok;
    $sent[] = $text;
    return $ok;
}
function sendCodeReturningResult($payload, $url)
{
    global $requests, $response;
    $requests[] = $payload;
    return $response;
}
check(etbAllowedChat(-100, '-100', '-200'));
check(etbAllowedChat(-200, '-100', '-200'));
check(!etbAllowedChat(-300, '-100', '-200'));
check(!etbAllowedChat(-200, '-100', '-200', true));
check(etbAllowedChat(-100, '-100', '-200', true));
check(etbCode('/MiXeD 123', null) === 'mixed 123');
check(etbCode('/ЁЖ  ŁÓDŹ-42', null) === 'ёж  łódź-42');
foreach (['', '/', 'разговор', '/foo@OtherBot', '//code', '/ test'] as $s) {
    check(etbCode($s, null) === null);
}
check(etbCode('/x', true) === null);
foreach (range(0, 22) as $event) {
    check(etbFinished($event) === in_array($event, [6, 17], true));
    check(etbTransition($event) === in_array($event, [16, 18, 19, 20, 21, 22], true));
}
$level = (object) ['LevelId' => 33, 'Number' => '2', 'HasAnswerBlockRule' => true,
    'BlockDuration' => 10, 'IsPassed' => false, 'Dismissed' => false];
$jsonObj = (object) ['Event' => 0, 'Level' => $level];
check(etbRefusal($jsonObj, false) !== null);
check(etbRefusal($jsonObj, true) === null);
$level->BlockDuration = 0;
check(etbRefusal($jsonObj, false) === null);
foreach (['IsPassed', 'Dismissed'] as $prop) {
    $level->$prop = true;
    check(etbRefusal($jsonObj, true) !== null);
    $level->$prop = false;
}
check(etbRefusal(null, false) !== null);
$action = (object) ['LevelId' => 33, 'LevelAction' => (object) ['Answer' => 'X', 'IsCorrectAnswer' => false],
    'BonusAction' => (object) ['IsCorrectAnswer' => true]];
$model = (object) ['Event' => 0, 'EngineAction' => $action];
check(etbVerdict($model, 33, false, 'X') === false);
check(etbVerdict($model, 33, true, 'X') === true);
check(etbVerdict($model, 33, false, 'X', true) === true);
check(etbVerdict($model, 34, true, 'X') === null);
check(etbVerdict($model, 33, false, 'Y') === null);
$model->Event = 4;
check(etbVerdict($model, 33, true, 'X') === null);
$model->Event = 20;
$action->LevelAction->IsCorrectAnswer = true;
check(etbVerdict($model, 33, false, 'X') === true);
$action->LevelAction->IsCorrectAnswer = null;
check(etbVerdict($model, 33, false, 'X') === null);
$gameSettings = ['json_url' => 'mock'];
$ok = true;
$response = '<html>login</html>';
sendUserCode(etbCode('/A&B', null), -100, '2', 33);
check(count($requests) === 1 && $requests[0]['LevelAction.Answer'] === 'a&b');
check(strpos($sent[0], 'неизвестен') !== false && strpos($sent[0], 'a&amp;b') !== false);
$action->BonusAction->Answer = 'БОНУС X';
$response = json_encode($model);
sendUserBonusCode(etbCode('/БоНус X', null), -100, '2', 33);
check(count($requests) === 2 && $requests[1]['BonusAction.Answer'] === 'бонус x');
check(strpos($sent[1], '✅') === 0);
check(etbVerdict($model, 33, true, 'бонус y') === null);
require_once __DIR__ . '/../function/panelDelivery.php';
$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE settings(id INTEGER,initial_level INTEGER,revision INTEGER);INSERT INTO settings VALUES(1,0,1)');
$db->exec(file_get_contents(__DIR__.'/../database/migrations/007_delivery.sql'));
$delivery = new EtbDelivery($db,1);
$queue = ['{"Event":19}', json_encode($jsonObj)];
$parser = new jsonParser('mock');
$parser->jsonDecode();
check($parser->LevelId === 33 && !$queue);
$queue = ['{"Event":16}', '{"Event":22}', 'unused'];
$pending = new jsonParser('mock');
check(count($queue) === 1);
$queue = [false];
$invalid = new jsonParser('mock');
$invalid->jsonDecode();
check($invalid->Event === null);
$sent = [];
$parser->messagesAdmin($delivery, -100);
check(!$sent);
$parser->json->Level->Messages = [(object) ['MessageId' => 8, 'MessageText' => 'second'],
    (object) ['MessageId' => 7, 'MessageText' => 'first']];
$ok = false;
$parser->messagesAdmin($delivery, -100);
check(!$delivery->sent('message', 7));
$ok = true;
$sent = [];
$parser->messagesAdmin($delivery, -100);
$parser->messagesAdmin($delivery, -100);
check(count($sent) === 2 && strpos($sent[0], 'first') !== false && $delivery->sent('message',8));
$delivery = new EtbDelivery($db,1);
$parser->json->Level->Helps = [(object) ['Number' => 1, 'HelpText' => 'hint']];
$parser->jsonHelps($delivery, -100);
check($delivery->sent('hint',1));
$parser->json->Level->Helps[] = (object) ['Number'=>3, 'HelpText'=>'third'];
$parser->jsonHelps($delivery,-100);
$delivery = new EtbDelivery($db,1);
$parser->json->Level->Helps[] = (object) ['Number'=>2, 'HelpText'=>'second'];
$sent = [];
$parser->jsonHelps($delivery,-100);
$parser->messagesAdmin($delivery,-100);
check(count($sent) === 1 && str_contains($sent[0], 'second'));
echo "OK: $count\n";
