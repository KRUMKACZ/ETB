<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../classes/jsonParser.class.php';
require_once __DIR__.'/../function/panelDelivery.php';
define('BOT_TOKEN','synthetic-test');
set_error_handler(static function ($n,$m,$f,$l) { throw new ErrorException($m,0,$n,$f,$l); });
function expectFormat(bool $ok): void
{
    if (!$ok) throw new RuntimeException('Formatter assertion at '.debug_backtrace()[0]['line']);
}
function requestToTelegram($data,$method='sendMessage',&$rejected=null,&$retryAt=null): bool
{
    global $requests,$fail,$reject,$limited;
    if ($limited ?? false) {
        $requests[] = [$method,$data];
        $retryAt = time()+30;
        return false;
    }
    $requests[] = [$method,$data];
    $rejected = $reject === count($requests);
    return !$rejected && $fail !== count($requests);
}
function curl_get($url) { return $GLOBALS['snapshot']; }
function sendInChat($chat,$text) { return requestToTelegram(['chat_id'=>$chat,'text'=>$text]); }
$fail = $reject = 0;
$url = 'https://tech.en.cx/gameengines/encounter/play/83354';
foreach ([
    '53.123456,19.654321','53,123456; 19,654321','N53.123456 E19.654321',
    '53.123456 с. ш. 19.654321 в. д.', '<b>53.123456</b>&nbsp;19.654321',
    '<a href="geo:53.123456,19.654321">здесь</a>',
    'https://www.google.com/maps/@53.123456,19.654321,15z',
    'https://yandex.ru/maps/?ll=1.000,2.000&amp;pt=19.654321%2C53.123456',
] as $input) expectFormat(TaskFormatter::format($input,$url)['points'] === [['53.123456','19.654321']]);
foreach (['99.1234 200.5678','-91.1234 14.2345','53.1234X 19.5432','53°61′12″N 19°10′11″E','2026.12345 19.4321',
    '<style>.a{color:red}</style><script>53.1234 19.2345</script>'] as $input) {
    expectFormat(!TaskFormatter::format($input,$url)['points']);
}
expectFormat(TaskFormatter::format("N 53 12.345 E 019 45.678",$url)['points'] === [['53.20575','19.7613']]);
expectFormat(TaskFormatter::format("N 53° 12.345'\nE 19° 45.678'",$url)['points'] === [['53.20575','19.7613']]);
expectFormat(TaskFormatter::format('53°12′34.5″N 19°45′12.3″W',$url)['points'] === [['53.2095833333','-19.7534166667']]);
expectFormat(TaskFormatter::format('−53.1111, -9.123456789',$url)['points'] === [['-53.1111','-9.123456789']]);
$input = '<style>.hidden{display:none}</style><b class="hidden">secret</b><p>Знак &amp; <strong>текст</strong></p><p>Б</p><span hidden>secret</span>'
    .'<div style="display:none"><img src="/hidden">answer</div><a href="javascript:bad()">X</a>'
    .'<ol><li>один</li><li>два</li></ol><img src="/a"><img src="/b"><img data-src="/a">';
$item = TaskFormatter::format($input,$url);
expectFormat(str_contains($item['html'],"Знак &amp; <b>текст</b>\nБ") && str_contains($item['html'],'2. два'));
expectFormat(!preg_match('/secret|answer|css|javascript/',$item['html']) && $item['notes'] !== '');
expectFormat($item['images'] === ['https://tech.en.cx/a','https://tech.en.cx/b']);
$hint = "<p><b>Уточнение координат</b></p>\r\n\r\n<p>Осмотрите дверь.</p>\n  \n"
    ."<p>&nbsp;</p><p>53.595789,19.566123</p><br><br/><br />\n<p><i>Западная стена</i></p>";
$compact = TaskFormatter::format($hint,$url);
expectFormat($compact['html'] === "<b>Уточнение координат</b>\nОсмотрите дверь.\n53.595789,19.566123\n<i>Западная стена</i>");
expectFormat($compact['points'] === [['53.595789','19.566123']]);
expectFormat(TaskFormatter::plain(TaskFormatter::format("<b>А<br></b><br><i>Б</i>",$url)['html']) === "А\nБ");
expectFormat(TaskFormatter::format("<pre>А\n\n  Б</pre>",$url)['html'] === "<pre>А\n  Б</pre>");
$raw = "<h2>Старая станция</h2>\r\n\r\n<img src=\"/station\"\r\n width=\"500\" alt=\"Станция\">\r\n<p>53.595123, 19.565432</p>";
$wrapped = str_replace("\n",'<br/>',$raw);
foreach ([$raw,$wrapped] as $source) {
    $station = TaskFormatter::format($source,$url);
    expectFormat($station['html'] === "<b>Старая станция</b>\n🖼 Фото 1 · Станция\n53.595123, 19.565432");
    expectFormat($station['heading'] === 'Старая станция' && $station['visiblePoint']);
}
foreach ([$raw,''] as $source) {
    $snapshot = json_encode(['Event'=>0,'Level'=>['Tasks'=>[['TaskText'=>$source,'TaskTextFormatted'=>$wrapped,'ReplaceNlToBr'=>false]]]]);
    $parser = new jsonParser('mock');
    $parser->jsonDecode();
    expectFormat($parser->task === ($source ?: $wrapped) && $parser->taskLineBreaks === ($source === ''));
}
expectFormat(TaskFormatter::format("А\r\n  Б<br>В",$url,false)['html'] === "А Б\nВ");
expectFormat(TaskFormatter::format('<img src="/1" alt="А"><br><img src="/2" title="Б">',$url)['html'] === '🖼 Фото 1–2 · 1. А · 2. Б');
$hunt = '<h1 hidden>secret</h1><h2>Фот<span hidden>secret</span>охота</h2>';
$i = 0;
foreach (['53.596111, 19.562222'=>4,'N53.601234 E19.571234'=>4,'53,612345; 19,582345'=>3] as $point=>$count) {
    $hunt .= "<p>$point</p>";
    for ($n=0;$n<$count;$n++) $hunt .= '<img src="/p'.(++$i).'">'."\r<br/>  ";
}
$hunt .= '<p>Повтор</p><img src="/p1"><p>53.596111, 19.562222</p>';
$result = TaskFormatter::format($hunt,$url);
expectFormat($result['heading'] === 'Фотохота' && count($result['points']) === 3 && count($result['images']) === 11);
expectFormat(str_contains($result['html'],"🖼 Фото 1–4\nN53.601234 E19.571234\n🖼 Фото 5–8\n53,612345; 19,582345\n🖼 Фото 9–11\nПовтор\n🖼 Фото 1\n"));
$sections = "<h2>Фотохота</h2><p>Найдите точки.</p>\r<br/>\r<br/>"
    .'<h3>Точка 1</h3><p>53.596111, 19.562222</p><img src="/1"><img src="/2">'
    .'<h3>Точка 2</h3><p>У входа.</p><hr><br><p><strong>Формат ответа:</strong> четыре цифры.</p>';
expectFormat(TaskFormatter::format($sections,$url)['html'] === "<b>Фотохота</b>\nНайдите точки.\n\n"
    ."<b>Точка 1</b>\n53.596111, 19.562222\n🖼 Фото 1–2\n\n<b>Точка 2</b>\nУ входа.\n\n<b>Формат ответа:</b> четыре цифры.");
expectFormat(TaskFormatter::format('<p>А</p><p><b>Ориентир</b></p><p><b>Красная</b> дверь</p><p>Б</p>',$url)['html']
    === "А\n\n<b>Ориентир</b>\n<b>Красная</b> дверь\nБ");
expectFormat(TaskFormatter::format('<hr><h2 hidden>secret</h2>А<hr><hr>Б<hr>',$url)['html'] === "А\n\nБ");
$long = '<b>'.str_repeat('💡 &amp; текст ',1500).'</b>';
$parts = TaskFormatter::parts($long);
expectFormat(count($parts) === 3 && str_contains(end($parts),'Продолжение'));
foreach ($parts as $part) {
    expectFormat(strlen(mb_convert_encoding(TaskFormatter::plain($part),'UTF-16LE','UTF-8'))<=8192);
    expectFormat(substr_count($part,'<b>') === substr_count($part,'</b>'));
}
$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE settings(id INTEGER,initial_level INTEGER,revision INTEGER);INSERT INTO settings VALUES(1,0,1)');
$db->exec(file_get_contents(__DIR__.'/../database/migrations/007_delivery.sql'));
$delivery = new EtbDelivery($db,1);
$requests = [];
$fail = 2;
expectFormat(TelegramSender::deliver($delivery,'-1','task/1','Тест',$long,$url) === null);
$delivery = new EtbDelivery($db,1);
$fail = 0;
expectFormat(TelegramSender::deliver($delivery,'-1','task/1','Тест',$long,$url) !== null);
expectFormat(count($requests) === 4 && $requests[1] === $requests[2]);
$requests = [];
$reject = 1;
TelegramSender::deliver($delivery,'-1','task/2','Тест','<b>Вход</b>',$url);
expectFormat(count($requests) === 2 && !isset($requests[1][1]['parse_mode']));
$reject = 0;
$requests = [];
TelegramSender::deliver($delivery,'-1','geo','Тест','<a href="geo:53.596111,19.567222">Открыть</a>',$url);
expectFormat(str_contains($requests[0][1]['text'],'📍 <code>53.596111, 19.567222</code>'));
$requests = [];
$photos = '';
for ($i=1;$i<=11;$i++) $photos .= '<img src="/pic'.$i.'.jpg">';
TelegramSender::deliver($delivery,'-1','task/3','Тест',$photos.'53.1234 19.5432',$url,'1/44/3');
expectFormat(array_column($requests,0) === ['sendMessage','sendMediaGroup','sendLocation']);
expectFormat(str_contains($requests[0][1]['text'],"В альбоме первые 5.\n\n🖼 Фото 1–11"));
expectFormat(substr_count($requests[0][1]['text'],'53.1234') === 1);
expectFormat(count(json_decode($requests[1][1]['media'])) === 5);
$buttons = json_decode($requests[2][1]['reply_markup'],true)['inline_keyboard'][0];
expectFormat(str_contains($buttons[0]['url'],'19.5432%2C53.1234') && str_contains($buttons[1]['url'],'53.1234%2C19.5432'));
$settings = ['game_chat_id'=>'-1','game_url'=>$url,'json_url'=>'mock','revision'=>1];
$query = (object)['id'=>555,'message'=>(object)['message_id'=>1,'chat'=>(object)['id'=>-1]],
    'data'=>json_decode($requests[0][1]['reply_markup'],true)['inline_keyboard'][1][0]['callback_data']];
$snapshot = json_encode(['Event'=>0,'Level'=>['LevelId'=>44,'Number'=>3,'Tasks'=>[['TaskText'=>$photos]]]]);
$requests = [];
TelegramSender::more($query,$settings);
expectFormat(array_column($requests,0) === ['answerCallbackQuery','sendMediaGroup','editMessageReplyMarkup']);
expectFormat(str_ends_with(json_decode($requests[1][1]['media'])[0]->media,'/pic6.jpg'));
$query->data = json_decode($requests[2][1]['reply_markup'],true)['inline_keyboard'][1][0]['callback_data'];
$requests = [];
TelegramSender::more($query,$settings);
expectFormat($requests[1][0] === 'sendPhoto' && str_ends_with($requests[1][1]['photo'],'/pic11.jpg'));
$requests = [];
TelegramSender::more($query,['revision'=>2]+$settings);
expectFormat(array_column($requests,0) === ['answerCallbackQuery']);
$requests = [];
TelegramSender::deliver($delivery,'-1','hint/3/1','Тест','53.1234 19.5432 и 52.1111 17.2222 и 53.1234 19.5432',$url);
expectFormat(count($requests) === 2 && substr_count($requests[1][1]['text'],'Google Maps') === 2);
// Повторы с новым экземпляром EtbDelivery моделируют очередной цикл runner.
$media = '<img src="/1"><img src="/2">53.1234 19.5432';
$attempt = static fn($id) => TelegramSender::deliver(new EtbDelivery($db,1),'-1',$id,'Тест',$media,$url);
$requests = [];
$fail = 2;
expectFormat($attempt('album') === null && $attempt('album') !== null);
expectFormat(array_column($requests,0) === ['sendMessage','sendMediaGroup','sendLocation','sendMediaGroup']);
$requests = [];
$fail = 3;
expectFormat($attempt('map') === null && $attempt('map') !== null);
expectFormat(array_column($requests,0) === ['sendMessage','sendMediaGroup','sendLocation','sendLocation']);
$requests = [];
$fail = 0;
$reject = 3;
expectFormat($attempt('map400') !== null && str_contains($requests[3][1]['text'],'Google Maps'));
$reject = 0;
$requests = [];
foreach ([2,4,5] as $fail) {
    expectFormat(($attempt('broken') !== null) === ($fail === 5));
}
expectFormat(array_column($requests,0) === ['sendMessage','sendMediaGroup','sendLocation','sendMediaGroup','sendMediaGroup']);
$fail = 0;
$requests = [];
$limited = true;
expectFormat($attempt('limited') === null);
$limited = false;
expectFormat($attempt('limited') === null && count($requests) === 1);
echo "Formatter OK\n";
