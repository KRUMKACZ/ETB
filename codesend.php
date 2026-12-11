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
require_once __DIR__ . '/function/sendUserBonusCode.php';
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
$updateTelegram = new jsonTelegram($content); // Создаем копию класса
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
$urlFileData = __DIR__ . '/files/data.txt';
$arrayFileData = is_readable($urlFileData) ? file($urlFileData, FILE_IGNORE_NEW_LINES) : [];
if (!isset($arrayFileData[8])) {
    return;
}
$idGameChat = $arrayFileData[4];
$idCoreChat = $arrayFileData[5];
$domenUrl = $arrayFileData[3];
$teamId = $arrayFileData[8];
$allowed = etbAllowedChat($chatId, $idGameChat, $idCoreChat);
if (!$allowed && $chatId !== -4075794597 && !in_array($text, ['/chatid', '/chatid@' . strtolower(NAME_BOT)], true)) {
    return;
}
$jsonObj = null;
// Подключение классов
/////////////////////////////////////////////////////////////////////////////////////

/////////////////////////////////////////////////////////////////////////////////////
// Обработка команд

$bodo = new bodo($chatId); // Создаем копию класса
$cesar = new cesar($chatId); // Создаем копию класса
$alfabet = new alfabet($chatId); // Создаем копию класса
$anagramm = new anagramm($chatId); // Создаем копию класса
$elementum = new elementum($chatId); // Создаем копию класса
$invite = new invite($chatId, $domenUrl, $teamId); // Создаем копию класса
$coordLocation = new coordLocation($chatId);

$command = commands(); // Функция вызова доступных команд

if (preg_match('~^(/\w+)@(\w+)$~uD', $text, $match)) {
    if ($match[2] !== strtolower(NAME_BOT)) {
        return;
    }
    $text = $match[1];
}
preg_match('~^/(\w+)(?:\s|$)~u', $text, $match);
$commMessege = [$match[1] ?? ''];

if ($chatId == -4075794597) { // Отправка информационного сообщения из info чата
    $chatid = array();
    $chatid[] = $arrayFileData[4]; // Полевой чат
    $chatid[] = $arrayFileData[5]; // Штабной чат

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
} elseif (in_array($text, $command, true)) {
    if ($text === '/opensectors') {
        $jsonObj = (new jsonParser($urlFileData))->json;
        if (($jsonObj->Event ?? null) !== 0 || !is_array($jsonObj->Level->Sectors ?? null)) {
            sendInChat($chatId, 'Сектора сейчас недоступны.');
            return;
        }
    }
    userRequestCommand($text, $chatId);
} elseif ($commMessege[0] == 'loc') { // Определение координат локации по адресу
    $adress = ltrim($text, "/loc");
    $coordLocation->getСoordinates($adress); // Отправляем адрес классу обработки
    $coordinates = $coordLocation->coordinates; // Получаем значение координат из класса
    sendInChat($chatId, $coordinates); // Отправляем координаты в чат
} elseif ($commMessege[0] == 'bodo') { // Запрашиваем метод "ширфа Бодо"
    $bodoText = ltrim($text, "/bodo");

    $bodo->bodo($bodoText); // Запрашиваем метод "ширфа Бодо"
    $bodoDeCode = $bodo->bodoDeCode; // Получаем декодированное значение
    sendInChat($chatId, $bodoDeCode); // Отправляем декодированный Бодо в чат

} elseif ($commMessege[0] == 'cesar') { // Запрашиваем метод "ширфа Цезаря"
    $cesarText = ltrim($text, "/cesar");

    $patter = "|[a-z]|is";
    if (preg_match($patter, $cesarText)) {
        $cesar->cesar($cesarText); // Запрашиваем метод "ширфа Цезаря"
    }

    $patter = "|[а-яё]|is";
    if (preg_match($patter, $cesarText)) {
        $cesar->cesaRus($cesarText); // Запрашиваем метод "ширфа Цезаря"
    }

} elseif ($commMessege[0] == 'alf') { // Перевод цифр в буквы алфавита
    $alfText = ltrim($text, "/alf");
    $alfText = trim($alfText, ' ');

    $patter = "|[0-9]+|is";
    if (preg_match($patter, $alfText)) {
        $alfabet->numAlf($alfText); // Перевод цифр в буквы алфавита
    }

    $patter = "|[a-z]|is";
    if (preg_match($patter, $alfText)) {
        $alfabet->alfEn($alfText); // Перевод букв в цифры En
    }

    $patter = "|[а-яё]|is";
    if (preg_match($patter, $alfText)) {
        $alfabet->alfRu($alfText); // Перевод букв в цифры Ru
    }

} elseif ($commMessege[0] == 'anag') { // Анаграмматор
    $anagText = ltrim($text, "/anag");
    $anagText = trim($anagText, ' ');
    $anagramm->anag($anagText); // Вызов метода анаграммирования
} elseif ($commMessege[0] == 'elem') { // Таблица менделеева
    $elementumText = ltrim($text, "/elem");
    $elementumText = trim($elementumText, ' ');
    $elementum->numElementum($elementumText); // Вызов метода выдачи хим. элементов
} elseif ($commMessege[0] == 'inv') { // Получение инвайта
    if ($chatId == $idGameChat) { //Проверка входящего запроса из чата игры
        $loginInvite = ltrim($text, "/inv");
        $loginInvite = trim($loginInvite, ' ');

        if (ctype_digit($loginInvite)) {
            $invite->inviteId($loginInvite); // Добавление id в основной состав
        } else {
            $invite->invitePost($loginInvite); // Добавление Никнейма в команду
        }
    } else {
        $data = array(
            'text' => "❗️ Функция доступна только из игрового чата!",
            'chat_id' => $chatId,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }
} else {
    $modePath = __DIR__ . '/files/config.txt';
    $mode = is_readable($modePath) ? trim((string) file_get_contents($modePath)) : 'off';
    $bonus = $mode === 'bonus';
    $code = etbCode($textAttention, $replyToMessage);
    if ($code === null || (!$bonus && $mode !== 'on')
        || !etbAllowedChat($chatId, $idGameChat, $idCoreChat, $bonus)) {
        return;
    }
    $parser = new jsonParser($urlFileData);
    // Настройки могли измениться, пока поступало сообщение.
    if ($parser->fileDataArray !== $arrayFileData) {
        return;
    }
    $jsonObj = $parser->json;
    $reason = etbRefusal($jsonObj, $bonus);
    if ($reason !== null) {
        sendInChat($chatId, $reason);
        return;
    }
    $level = $jsonObj->Level;
    if ($bonus) {
        sendUserBonusCode($code, $chatId, $level->Number, $level->LevelId);
    } else {
        sendUserCode($code, $chatId, $level->Number, $level->LevelId);
    }
}
