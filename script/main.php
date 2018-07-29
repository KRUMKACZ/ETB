<?php
set_time_limit(0);
$start = microtime(1);


///////////////////////////////////////////////////////////////////////////
// Подключаем функции, классы и файлы с настройками

include_once('../config/telegramConfig.php');
include_once('../function/functionParser.php');
include_once('../function/requestToTelegram.php');
include_once('../function/requestToTelegramSendPhoto.php');
include_once('../function/sendHintInChat.php');
include_once('../function/sectorsCount.php');
include_once('../function/statusGame.php');

require_once ('../classes/fwrite.class.php');
require_once ('../classes/read.class.php');
require_once ('../classes/jsonParser.class.php');

include_once ('autorise_parser.php');


$fileData = '../files/data.txt';
$linkFileHelp = '../files/hints.txt';
$linkFileLevel = '../files/level.txt';
$linkFileMessageId = '../files/messageId.txt';

// Подключаем функции, классы и файлы с настройками
///////////////////////////////////////////////////////////////////////////


$jsonObj = new jsonParser($fileData); // Создаем новый экземпляр класса
$jsonObj->jsonDecode(); // Вызываем метод парсинга Json движка

$LevelName = $jsonObj->LevelName; // Имя уровня
$LevelNumber = $jsonObj->LevelNumber; // Номер уровня
$LevelId = $jsonObj->LevelId; // ID формы ввода кода
$Event = $jsonObj->Event; // Состояние движка
$chatId = $jsonObj->fileDataArray[4];


$levelNumberName = $LevelNumber . ".  " . $LevelName; // Имя и номер уровня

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



///////////////////////////////////////////////////////////////////////////
// Сообщение автора

$readFileMessageId = new fReadFile($linkFileMessageId); // Создаем новый обьект
$readFileMessageId->read(); // Вызываем метод считывания файла
$MessageIdFile = $readFileMessageId->fReadResult; // Получаем содержимое файла (id сообщение автора)

$jsonObj->MessagesAdmin(); // Инициализируем новый метод получения сообщения автора
$MessageId = $jsonObj->MessageId; // ID сообщения в системе
$MessageText = $jsonObj->MessageText; // Текст сообщения автота
$OwnerLogin = $jsonObj->OwnerLogin; // Логин автора сообщения

if ($MessageId !== NULL and $MessageId > $MessageIdFile) {
	$fileWrite = new fWriteDb($linkFileMessageId);
	$fileWrite->write($MessageId); // Перезапись ID сообщения автора

	$MessagesAdmin = "💬️ <b>Сообщение автора</b>\n<b>" . $OwnerLogin . ":</b> " . $MessageText;
	sendHintInChat($chatId, $MessagesAdmin);
	exit();
}

// Сообщение автора
///////////////////////////////////////////////////////////////////////////


$sectorsCount = sectorsCount($jsonObj->json); // Получаем кол-во секторов


///////////////////////////////////////////////////////////////////////////
// Получение задания / очистка от тегов / поиск картинок

$task = $jsonObj->task; // Получаем задание из движка
$imageTask = $task; // Вносим задание в перепенную
$filtrImage = '#<img.*?src=["\']*([\S]+)["\'].*?>#si';
preg_match_all($filtrImage, $imageTask, $urlimage); // Парсим ссылки на картинку из зазания
$countURLimage = count($urlimage[1]);

$task = preg_replace("|<img[\s\S]+>|iU", " <i>img</i> ", $task); // Обрезка тега
$task = strip_tags($task, '<br><b>');
$task = str_replace("<br/>", "\n", $task);
$task = $task . "\n" . $urlimage[1][0];

// Получение задания / очистка от тегов / поиск картинок
///////////////////////////////////////////////////////////////////////////


///////////////////////////////////////////////////////////////////////////
// Читаем файлы

$readFileLevel = new fReadFile($linkFileLevel); // Создаем новый обьект
$readFileLevel->read(); // Вызываем метод считывания файла

$readFileHelps = new fReadFile($linkFileHelp); // Создаем новый обьект
$readFileHelps->read(); // Вызываем метод считывания файла

// Читаем файлы
///////////////////////////////////////////////////////////////////////////


///////////////////////////////////////////////////////////////////////////
// Проверка состояния игры и выполнения заданых функций

if ($Event > 0) 
{
	$Event = statusGame($Event); // Состояние игры
} else 
{
	$Event = 'Игра в активном состоянии';

	if ($LevelNumber > $readFileLevel->fReadResult) // Отправка сообщения в чат (оптимизировано для нелинейной последовательности)
	{
		$fileWriteLevel = new fWriteDb($linkFileLevel);
		$fileWriteLevel->write($LevelNumber); // Перезапись номера уровня в БД

		$levelText = "❗️ #АП $levelNumberName \n<b>$sectorsCount</b> \n$timeoutSend"; // Отправка Апа и Кол-ва уровней
		sendLevelInChat($chatId, $levelText);

		$textTask = "📜 <b>Задание:</b> \n $task"; // Отправка задания в чат
		sendTaskInChat($chatId, $textTask);

			if ($countURLimage > 1) // Отправка картинок в чат
			{
				foreach ($urlimage[1] as $imageUrl) 
				{
					sendPhotoInChat($chatId, $imageUrl);
				}
			}


		$searchCoordinates = "/([0-9]{2,3}\.[0-9]{4,6})(\S?)(\s{1,3})([0-9]{2,3}\.[0-9]{4,6})/";
		preg_match($searchCoordinates, $task, $coordinates); // Поиск координт в задании
		if ($coordinates[0]) 
		{
			sendTaskInChat($chatId, $coordinates[0]); // Отправка координат в чат
		} 


		$fileWrite = new fWriteDb($linkFileHelp);
		$fileWrite->write('0'); // Перезапись статуса подсказок после получения нового задания
		exit();
	}

		$jsonObj->jsonHelps(); // Вызываем метод считывания файла

		$hintNumberOne = $jsonObj->helpNumOne; // Номер подсказки
		$hintNumberTwo = $jsonObj->helpNumTwo;
		$hintNumberThree = $jsonObj->helpNumThree;
		$hintNumberFor = $jsonObj->helpNumFor;
		$hintNumberFive = $jsonObj->helpNumFive;


		$hintOne = $jsonObj->helpOne; // Текст подсказки
		$hintTwo = $jsonObj->helpTwo;
		$hintThree = $jsonObj->helpThree;
		$hintFor = $jsonObj->helpFor;
		$hintFive = $jsonObj->helpFive;


		if ($hintOne == false) 
		{
			$hintOne = 'Подсказки еще нет';
		} elseif ($hintOne == true and $hintNumberOne > $readFileHelps->fReadResult) 
		{
			$fileWrite = new fWriteDb($linkFileHelp);
			$fileWrite->write($hintNumberOne);

			$hintOne = strip_tags($hintOne, '<br><b>');
			$hintOne = str_replace("<br/>", "\n", $hintOne);

			$hintText = "🚑 <b>#Подсказка 1</b> \n $hintOne";
			sendHintInChat($chatId, $hintText);
			exit();
		}


		if ($hintTwo == false) {
			$hintTwo = 'Подсказки еще нет';
		} elseif ($hintTwo == true and $hintNumberTwo > $readFileHelps->fReadResult) 
		{
			$fileWrite = new fWriteDb($linkFileHelp);
			$fileWrite->write($hintNumberTwo);

			$hintTwo = strip_tags($hintTwo, '<br><b>');
			$hintTwo = str_replace("<br/>", "\n", $hintTwo);

			$hintText = "🚑 <b>#Подсказка 2</b> \n $hintTwo";
			sendHintInChat($chatId, $hintText);
			exit();
		}


		if ($hintThree == false) {
			$hintThree = 'Подсказки еще нет';
		} elseif ($hintThree == true and $hintNumberThree > $readFileHelps->fReadResult) 
		{
			$fileWrite = new fWriteDb($linkFileHelp);
			$fileWrite->write($hintNumberThree);

			$hintThree = strip_tags($hintThree, '<br><b>');
			$hintThree = str_replace("<br/>", "\n", $hintThree);

			$hintText = "🚑 <b>#Подсказка 3</b> \n $hintThree";
			sendHintInChat($chatId, $hintText);
			exit();
		}


		if ($hintFor == false) {
			$hintFor = 'Подсказки еще нет';
		} elseif ($hintFor == true and $hintNumberFor > $readFileHelps->fReadResult) 
		{
			$fileWrite = new fWriteDb($linkFileHelp);
			$fileWrite->write($hintNumberFor);

			$hintFor = strip_tags($hintFor, '<br><b>');
			$hintFor = str_replace("<br/>", "\n", $hintFor);

			$hintText = "🚑 <b>#Подсказка 4</b> \n $hintFor";
			sendHintInChat($chatId, $hintText);
			exit();
		}


		if ($hintFive == false) {
			$hintFive = 'Подсказки еще нет';
		} elseif ($hintFive == true and $hintNumberFive > $readFileHelps->fReadResult) 
		{
			$fileWrite = new fWriteDb($linkFileHelp);
			$fileWrite->write($hintNumberFive);

			$hintFive = strip_tags($hintFive, '<br><b>');
			$hintFive = str_replace("<br/>", "\n", $hintFive);

			$hintText = "🚑 <b>#Подсказка 5</b> \n $hintFive";
			sendHintInChat($chatId, $hintText);
			exit();
		}
	}

// Проверка состояния игры и выполнения заданых функций
///////////////////////////////////////////////////////////////////////////


echo microtime(1) - $start;
?>

<!--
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