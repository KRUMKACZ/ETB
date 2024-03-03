<?php
/////////////////////////////////////////////////////////////////////////////////////
// Подключаем функции, классы и файлы с настройками

include_once 'function/command.php';
include_once 'function/requestToTelegram.php';
include_once 'function/sendCodeReturningResult.php';
include_once 'function/sectorsCount.php';
include_once 'function/sectorsOpenCount.php';
include_once 'function/functionParser.php';
include_once 'function/sendUserCode.php';
include_once 'function/sendUserBonusCode.php';
include_once 'function/userRequestCommand.php';

include_once 'config/telegramConfig.php';
include_once 'config/brauserConfig.php';
include_once 'script/autorise.php';

function autoloder($class)
{
    $file = "classes/{$class}.class.php";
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

// Обработка данный из Telegram
/////////////////////////////////////////////////////////////////////////////////////

/////////////////////////////////////////////////////////////////////////////////////
// Подключение классов

$configFile = 'files/config.txt'; // Путь к файлу состояния отправки кодов on/off
$urlFileData = 'files/data.txt'; // Путь к файлу настроек движка

$readFile = new fReadFile($configFile); // Создаем копию классла
$readFile->read(); // Получаем данные из движка в обькты

$onOffBonus = $readFile->fReadResult;

$sendUserCode = new jsonParser($urlFileData); // Создаем копию классла
$sendUserCode->jsonDecode(); // Получаем данные из движка в обькты

$arrayFileData = $sendUserCode->fileDataArray; // Массив из файла с настройками игры
$jsonObj = $sendUserCode->json; // Получаем декодированный json движка
$levelNumber = $sendUserCode->LevelNumber; // Получаем номер уровня
$levelId = $sendUserCode->LevelId; //Получаем ID поля ввода
$hasAnswerBlock = $sendUserCode->hasAnswerBlockRule; // Проверка движка на блокировку ответов

$domenUrl = $arrayFileData[3]; // Адрес домена
$idGameChat = $arrayFileData[4]; // Id игрового чата
$teamId = $arrayFileData[8]; // Id команды в движке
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

$commMessegeReg = "/\w+/"; // Регулярка для разбивки сообщения на части
preg_match($commMessegeReg, $text, $commMessege); // Поиск команды в сообщении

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
} elseif (in_array($text, $command)) {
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
        $cesar->cesaRus($cesarText, $chatId); // Запрашиваем метод "ширфа Цезаря"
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
} elseif ($onOffBonus == 'on') { // Включение отправки кодов в основное поле
    if ($chatId == $idGameChat or $chatId == '50159336') { //Проверка входящего запроса из чата игры или из личного чата
        if ($hasAnswerBlock == false and !$replyToMessage) { // Проверка на блокировку и цитирование в чате
            sendUserCode($text, $chatId, $levelNumber, $levelId);
        }

        if ($hasAnswerBlock == true and !$replyToMessage) { // Проверка на блокировку и цитирование в чате
            $codesend_off = "🔒 На уровне настроена блокировка ввода. Отправка из чата заблокирована автоматически! \nПри необходимости, включите отправку кодов в <b>бонусное поле</b> через меню бота.";
            $data = array(
                'text' => $codesend_off,
                'chat_id' => $chatId,
                'parse_mode' => 'HTML',
            );
            requestToTelegram($data);
        }
    } else {
        $data = array(
            'text' => "❗️ Отправка кодов доступна только из игрового чата!",
            'chat_id' => $chatId,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }

} elseif ($onOffBonus == 'bonus') { // Включение отправки кодов в бонусное поле
    if ($chatId == $idGameChat) { //Проверка входящего запроса из чата игры
        sendUserBonusCode($text, $chatId, $levelNumber, $levelId);
    } else {
        $data = array(
            'text' => "❗️ Отправка бонусных кодов доступна только из игрового чата!",
            'chat_id' => $chatId,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }
}

exit();

// Обработка команд
/////////////////////////////////////////////////////////////////////////////////////

/////////////////////////////////////////////////////////////////////////////////////
// Логирование
/*
function teleToLog($log) {
$myFile = './files/log.txt';
$fh = fopen($myFile, 'a') or die('can\'t open file');
if ((is_array($log)) or (is_object($log)) or $log) {
$updateArray = print_r($log, TRUE);
fwrite($fh, $updateArray . "\n");
} else {
fwrite($fh, $log . "Лог пуст!" . "\n");
}
fclose($fh);
}
teleToLog($idGameChat);
 */
// Логирование
/////////////////////////////////////////////////////////////////////////////////////
