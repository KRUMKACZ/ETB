<?php
/////////////////////////////////////////////////////////////////////////////////////
// Подключаем функции, классы и файлы с настройками

require_once __DIR__ . '/function/gameRules.php';
require_once __DIR__ . '/function/command.php';
require_once __DIR__ . '/function/requestToTelegram.php';
require_once __DIR__ . '/function/sendCodeReturningResult.php';
require_once __DIR__ . '/function/sectorsCount.php';
require_once __DIR__ . '/function/sectorsOpenCount.php';
require_once __DIR__ . '/function/functionParser.php';
require_once __DIR__ . '/function/sendUserCode.php';
require_once __DIR__ . '/function/telegramUpdates.php';
require_once __DIR__ . '/function/userRequestCommand.php';

require_once __DIR__ . '/config/telegramConfig.php';
require_once __DIR__ . '/config/brauserConfig.php';
require_once __DIR__ . '/script/autorise.php';

function autoloder($class)
{
    $file = __DIR__ . "/classes/{$class}.class.php";
    if (file_exists($file)) {
        require_once $file;
    }
}
spl_autoload_register('autoloder'); // Загружаем автолодер для классов

// Подключаем функции, классы и файлы с настройками
/////////////////////////////////////////////////////////////////////////////////////

/////////////////////////////////////////////////////////////////////////////////////
// Обработка данный из Telegram

$content = file_get_contents('php://input'); // Получаем json сообщения телеграм
$updateTelegram = new jsonTelegram($content);
$callback = $updateTelegram->jsonTelegram->callback_query ?? null;
if (is_object($callback)) {
    require_once __DIR__.'/function/panelSettings.php';
    require_once __DIR__.'/classes/jsonParser.class.php';
    TelegramSender::more($callback, etbCurrentSettings() ?: []);
    return;
}
$updateTelegram->jsonDecode(); // Получаем данные из Телеграм в обькты

$chatId = $updateTelegram->chatId; // Получаем ID чата откуда была отправлена команда
$text = $updateTelegram->text; // Текст сообщения
$textAttention = $updateTelegram->textAttention; // Получаем сообщения для проверки на INFO чат
$replyToMessage = $updateTelegram->replyToMessage; // Проверка кода на цитирование
$newUser = $updateTelegram->newUser; // Получаем имя вошедшего в чат
$exitUser = $updateTelegram->exitUser; // Получаем имя вышедшего из чата
$replyToMessageId = $updateTelegram->replyToMessageId; // ID цитируемого ботом сообщения

if (!is_int($chatId) || ($text === '' && !$newUser && !$exitUser)) {
    return;
}
require_once __DIR__ . '/function/panelSettings.php';
$gameSettings = etbCurrentSettings();
$idGameChat = (string)($gameSettings['game_chat_id'] ?? '');
$idCoreChat = (string)($gameSettings['staff_chat_id'] ?? '');
$allowed = etbAllowedChat($chatId, $idGameChat, $idCoreChat);
$private = $chatId > 0 && ($updateTelegram->jsonTelegram->message->chat->type ?? '') === 'private';
$text = etbCommandText($text);
if ($text === null) {
    return;
}
if ($chatId !== -4075794597) {
    if (($allowed || $private || $text === '/chatid') && etbLocalCommand($text, $chatId)) {
        return;
    }
    if (!$allowed) {
        if ($private && in_array($text, ['/help', '/start'], true)) {
            sendInChat($chatId, "В личном чате доступны:\n/chatid — ID чата\n/abc — алфавит\n/elem 27 20 49 — элементы\n/alf 1 2 3 — алфавитный конвертер\n/cesar абв — шифр Цезаря");
        }
        return;
    }
}
if (!$gameSettings) {
    return;
}
$jsonObj = null;
preg_match('~^/(\w+)(?:\s|$)~u', $text, $match);
$command = $match[1] ?? '';
// Удалённые команды не должны становиться игровыми кодами.
if (in_array($command, ['inv','loc'], true)) return;

if ($chatId == -4075794597) { // Отправка информационного сообщения из info чата
    $chatid = array();
    $chatid[] = $idGameChat; // Полевой чат
    $chatid[] = $idCoreChat; // Штабной чат

    foreach ($chatid as $key => $value) { // Отправка информационного сообщения в чаты
        $text = ltrim($textAttention, "/");
        $textSend = "🅰️ <b>Attention! Important information!</b> ‼️\n $text";
        $data = array(
            'text' => $textSend,
            'chat_id' => $value,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }
} elseif (in_array($text, commands(), true)) {
    if ($text === '/opensectors') {
        $jsonObj = (new jsonParser($gameSettings['json_url']))->json;
        if (($jsonObj->Event ?? null) !== 0 || !is_array($jsonObj->Level->Sectors ?? null)) {
            sendInChat($chatId, 'Сектора сейчас недоступны.');
            return;
        }
    }
    userRequestCommand($text, $chatId, $gameSettings['revision']);
} elseif ($command === 'bodo') {
    $bodo = new bodo();
    $bodo->bodo(trim(substr($text, 5)));
    sendInChat($chatId, htmlspecialchars($bodo->bodoDeCode, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
} elseif ($command === 'anag') {
    (new anagramm($chatId))->anag(trim(substr($text, 5)));
} else {
    $mode = $gameSettings['code_mode'];
    $bonus = $mode === 'bonus';
    $code = etbCode($textAttention, $replyToMessage);
    if ($code === null || (!$bonus && $mode !== 'on')
        || !etbAllowedChat($chatId, $idGameChat, $idCoreChat, $bonus)) {
        return;
    }
    $parser = new jsonParser($gameSettings['json_url']);
    // Настройки могли измениться, пока поступало сообщение.
    $current = etbCurrentSettings();
    if (!$current || $current['revision'] !== $gameSettings['revision'] || $current['code_mode'] !== $mode) {
        return;
    }
    $jsonObj = $parser->json;
    $reason = etbRefusal($jsonObj, $bonus);
    if ($reason !== null) {
        sendInChat($chatId, $reason);
        return;
    }
    $level = $jsonObj->Level;
    $updateId = $updateTelegram->jsonTelegram->update_id ?? null;
    if (!is_int($updateId) || $updateId < 0) return;
    try {
        $db = (new EtbDatabase())->connect();
        if (!etbClaimCode($db, $updateId, $chatId, $gameSettings['revision'], $mode)) return;
    } catch (Throwable) {
        error_log('ETB: не удалось зарегистрировать update_id. Код не отправлен.');
        http_response_code(503);
        return;
    }
    sendUserCode($code, $chatId, $level->Number, $level->LevelId, $bonus);
    etbFinishCode($db, $updateId);
}
