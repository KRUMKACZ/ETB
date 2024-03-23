<?php
set_time_limit(0);
$start = microtime(1);

///////////////////////////////////////////////////////////////////////////
// Подключаем функции, классы и файлы с настройками

include_once 'autorise.php';
include_once '../config/telegramConfig.php';
include_once '../config/brauserConfig.php';

include_once '../function/functionParser.php';
include_once '../function/requestToTelegram.php';
include_once '../function/sectorsCount.php';
include_once '../function/statusGame.php';

function autoloder($class)
{
    $file = "../classes/{$class}.class.php";
    if (file_exists($file)) {require_once $file;}
}
spl_autoload_register('autoloder'); // Загружаем автолодер для классов

$fileData = '../files/data.txt';
$linkFileHelp = '../files/hints.txt';
$linkFileLevel = '../files/level.txt';
$linkFileMessageId = '../files/messageId.txt';

// Подключаем функции, классы и файлы с настройками
///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
// Создаем управляющий класс

$jsonObj = new jsonParser($fileData); // Создаем новый экземпляр класса
$jsonObj->jsonDecode(); // Вызываем метод парсинга Json движка

$levelName = $jsonObj->LevelName; // Имя уровня
$levelNumber = $jsonObj->LevelNumber; // Номер уровня
$event = $jsonObj->Event; // Состояние движка
$chatId = $jsonObj->fileDataArray[4]; // ID чата для отправки задайний и пр. данных
$numberGame = $jsonObj->fileDataArray[7]; // Номер игры для логирования
$hasAnswerBlock = $jsonObj->hasAnswerBlockRule; // Проверка движка на блокировку ответов
$taskNoFormat = $jsonObj->task; // Неотформатированный текст задания

//echo $taskNoFormat;
// Создаем управляющий класс
///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
// Автопереход

$levelNumberName = $levelNumber . ".  " . $levelName; // Имя и номер уровня

$timeout = $jsonObj->timeout; // Время до автоперехода
if ($timeout == 0) {
    $timeoutSend = 'Нет автоперехода';
} else {
    $timeoutMin = $timeout / 60; // Время до автоперехода
    if ($timeoutMin > 60) {
        $h = gmdate("H", $timeout);
        $m = gmdate("i", $timeout);
        $timeoutH = "$h час. $m мин.";
        $timeoutSend = "⏱ Автопереход через " . $timeoutH;
    } else {
        $timeoutSend = "⏱ Автопереход через " . $timeoutMin . " мин.";
    }
}

// Автопереход
///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
// Сообщение автора

$readFileMessageId = new fReadFile($linkFileMessageId); // Создаем новый обьект
$readFileMessageId->read(); // Вызываем метод считывания файла
$messageIdFile = $readFileMessageId->fReadResult; // Получаем содержимое файла (id сообщение автора)

$jsonObj->messagesAdmin(); // Инициализируем новый метод получения сообщения автора
$messageId = $jsonObj->messageId; // ID сообщения в системе
$messageText = $jsonObj->messageText; // Текст сообщения автота
$ownerLogin = $jsonObj->ownerLogin; // Логин автора сообщения

if ($messageId !== null and $messageId > $messageIdFile) {
    $fileWrite = new fWriteDb($linkFileMessageId);
    $fileWrite->write($messageId); // Перезапись ID сообщения автора

    $messagesAdmin = "💬️ <b>Сообщение автора</b>\n<b>" . $ownerLogin . ":</b> " . $messageText;
    sendInChat($chatId, $messagesAdmin);
    exit();
}

// Сообщение автора
///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
// Получаем кол-во секторов

if ($jsonObj->json->Level != null) {
    $sectorsCount = sectorsCount($jsonObj->json); // Получаем кол-во секторов
}

// Получаем кол-во секторов
///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
// Читаем файлы

$readFileLevel = new fReadFile($linkFileLevel); // Создаем новый обьект
$readFileLevel->read(); // Вызываем метод считывания файла с номером уровня

// Читаем файлы
///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
// Логирование выдачи заданий, ложныех срабатываний и текста заадний

function teleToLogIssueLevels($log)
{
    $myFile = '../files/issueLevels.txt';
    $fh = fopen($myFile, 'a') or die('can\'t open file');
    if ((is_array($log)) or (is_object($log)) or $log) {
        $updateArray = print_r($log, true);
        fwrite($fh, $updateArray . "\n");
    } else {
        fwrite($fh, $log . "Лог пуст!" . "\n");
    }
    fclose($fh);
}

// Логирование выдачи заданий, ложныех срабатываний и текста заадний
///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
// Проверка состояния игры и выполнения заданых функций

if ($event > 0) {
    $event = statusGame($event); // Состояние игры
} else {

    $event = 'Игра в активном состоянии';

    if (!empty($levelNumber)) {

        if ($levelNumber != $readFileLevel->fReadResult) // Лог изменения номера уровня!
        {

            teleToLogIssueLevels("Выдача задания. Уровень " . $levelNumber);

///////////////////////////////////////////////////////////////////////////
            // Перезапись номера уровня в БД

            $fileWriteLevel = new fWriteDb($linkFileLevel);
            $fileWriteLevel->write($levelNumber); // Перезапись номера уровня в БД

// Перезапись номера уровня в БД
            ///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
            // Получение задания / очистка от тегов / поиск картинок

            $jsonObj->formatText($taskNoFormat); // Инициализируем новый метод получения сообщения автора
            $task = $jsonObj->formatText; // Отформатированное задание
            $urlImage = $jsonObj->urlImage; // Массив ссылок на картинки
            $countURLimage = $jsonObj->countURLimage; // Кол-во картинок
            $coordinates = $jsonObj->coordinates; // Получение координат из задания

// Получение задания / очистка от тегов / поиск картинок
            ///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
            // Отправка номера уровня с проверкой на блокировку кодов

            if ($hasAnswerBlock == true) {
                $AnswerBlock = "🔒 <b>Внимание!</b> На уровне ограничение ввода кодов!";
                $levelText = "❗️ #АП $levelNumberName \n<b>$sectorsCount</b> \n$timeoutSend \n$AnswerBlock";
                // Отправка Апа и Кол-ва уровней
            } else {
                $levelText = "❗️ #АП $levelNumberName \n<b>$sectorsCount</b> \n$timeoutSend";
                // Отправка Апа и Кол-ва уровней
            }
            sendInChat($chatId, $levelText);

// Отправка номера уровня с проверкой на блокировку кодов
            ///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
            // Отправка заданий в чат

            $textTask = "📜 <b>Задание:</b> \n $task"; // Отправка задания в чат
            sendInChat($chatId, $textTask);

            $taskLogFileUrl = "../files/logFiles/taskLog/game_$numberGame.txt";
            $writeTask = new writeLogFile($taskLogFileUrl);
            $writeTask->write("Уровень $levelNumber \n 📜 Задание: \n $task"); // Запись текста задания в лог

// Отправка заданий в чат
            ///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
            // Отправка каритнок в чат

            if ($countURLimage > 1) // Проверка кол-ва картинок
            {
                $i = 0;
                foreach ($urlImage[1] as $imageUrl) // Выбор ссылок на картинки из массива
                {
                    sendPhotoInChat($chatId, $imageUrl);
                    $i++;
                    if ($i == 5) {
                        break;
                    }
                    // Отправка N картинок в чат (установить нужное значение)
                }
            }

// Отправка каритнок в чат
            ///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
            // Отправка координат

            if ($coordinates[0]) {
                sendInChatCoordinates($chatId, $coordinates); // Отправка координат в чат (точка на карте)
                sendInChatMarkDown($chatId, $coordinates[0]); // Отправка координат в чат
            }

// Отправка координат
            ///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
            // Перезапись статуса подсказок после получения нового задания

            $fileWrite = new fWriteDb($linkFileHelp);
            $fileWrite->write('0'); // Перезапись статуса подсказок после получения нового задания
            exit();

// Перезапись статуса подсказок после получения нового задания
            ///////////////////////////////////////////////////////////////////////////

        }

    } else {
        teleToLogIssueLevels("Ложное срабатывание не пройдет! " . $levelNumber);
    }

    $jsonObj->jsonHelps($linkFileHelp, $chatId); // Проверка подсказок
}

// Проверка состояния игры и выполнения заданых функций
///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
// Логирование
$timeLog = microtime(1) - $start;

$myFile = "../files/logFiles/gamesLog/logGames_$numberGame.txt";
$writeLog = new writeLogFile($myFile);
$writeLog->write($timeLog); // Перезапись статуса подсказок после получения нового задания

// Логирование
///////////////////////////////////////////////////////////////////////////

?>

<div class="row content_one">
    <div class="col-xs-2">
        Уровень движка:
    </div>
    <div class="col-xs-1">
        <?php
echo $levelNumber;
?>
    </div>
    <div class="col-xs-2">
        Статус игры:
    </div>
    <div class="col-xs-5">
        <div id="ajax"></div>
        <?php
echo '<div class="event">' . $event . '</div>';
?>
    </div>
</div>

<div class="row content_three">
    <div class="col-xs-3">
        Текущий:
    </div>
    <div class="col-xs-5">
        <?php
echo $levelNumberName;
?>

    </div>
</div>

<div class="row content_three_point_one">
    <div class="col-xs-3">
        Автопереход через:
    </div>
    <div class="col-xs-5">
        <?php
echo $timeoutSend;
?>
    </div>
</div>

<div class="row content_three_point_one">
    <div class="col-xs-3">
        Кол-во секторов:
    </div>
    <div class="col-xs-5">
        <?php
echo $sectorsCount;
?>
    </div>
</div>

<div class="row content_five">
    <div class="col-xs-3">
        <?php echo 'Сейчас: ' . date('Y-m-d H:i:s A') . "\n"; ?>
    </div>
</div>

<!--
/////////////////////////////////////////////////////////////////////////////////////
// Логирование
/*
   function teleToLog($log) {
        $myFile = '../files/logError.txt';
        $fh = fopen($myFile, 'a') or die('can\'t open file');
        if ((is_array($log)) or (is_object($log)) or $log) {
            $updateArray = print_r($log, TRUE);
            fwrite($fh, $updateArray . "\n");
        } else {
            fwrite($fh, $log . "Лог пуст!" . "\n");
        }
        fclose($fh);
    }
    teleToLog($timeLog);
    */
 // Логирование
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
    teleToLog($json);
*/
 // Логирование
 /////////////////////////////////////////////////////////////////////////////////////


/////////////////////////////////////////////////////////////////////////////////////
// Дебагер
/*
		 function debug($data)
		{
			echo '<pre>' . print_r($data, 1) . '</pre>';
		}
		debug($jsonObj); // Дебагер
*/
// Дебагер
/////////////////////////////////////////////////////////////////////////////////////
-->