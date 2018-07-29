<?php
/////////////////////////////////////////////////////////////////////////////////////
// Подключаем функции, классы и файлы с настройками
include_once('function/cesar.php');
include_once('function/command.php');
include_once('function/locator.php');
include_once('function/requestToTelegram.php');
include_once('function/requestToTelegramSendPhoto.php');
include_once('function/sendCodeReturningResult.php');
include_once('function/sectorsCount.php');
include_once('function/sectorsOpenCount.php');
include_once('function/sendAdressCoordinates.php');
include_once('function/sendUserCode.php');
include_once('function/sendUserBonusCode.php');
include_once('function/userRequestCommand.php');

include_once('classes/jsonParser.class.php');
include_once('classes/fwrite.class.php');
include_once('classes/read.class.php');

include_once('config/telegramConfig.php');
include_once('script/autorise.php');
// Подключаем функции, классы и файлы с настройками
/////////////////////////////////////////////////////////////////////////////////////


/////////////////////////////////////////////////////////////////////////////////////
// Обработка данный из Telegram

$content = file_get_contents('php://input'); // Получаем json сообщения телеграм
$update = json_decode($content); // Декодируем json сообщения
$chat_id = $update->message->chat->id; // Получаем ID чата откуда была отправлена команда
$text = $update->message->text; // Текст сообщения
$text = trim($text); // Обрезаем проблеы по краям сообщения
$text = mb_strtolower($text, 'UTF-8'); // Переводим команду в нижний регистр

$textAttention = $update->message->text; // Получаем сообщения для проверки на INFO чат
$newUser = $update->message->new_chat_participant->first_name; // Получаем имя вошедшего в чат
$exitUser = $update->message->left_chat_participant->first_name; // Получаем имя вышедшего из чата

// Обработка данный из Telegram
/////////////////////////////////////////////////////////////////////////////////////


$configFile = 'files/config.txt'; // Путь к файлу состояния отправки кодов on/off
$urlFileData = 'files/data.txt'; // Путь к файлу настроек движка


$readFile = new fReadFile($configFile); // Создаем копию классла
$readFile->read(); // Получаем данные из движка в обькты

$onOffBonus = $readFile->fReadResult;


$sendUserCode = new jsonParser($urlFileData); // Создаем копию классла
$sendUserCode->jsonDecode(); // Получаем данные из движка в обькты

$arrayFileData = $sendUserCode->fileDataArray; // Массив из файла с настройками игры
$jsonObj = $sendUserCode->json; // Получаем декодированный json движка
$LevelNumber = $sendUserCode->LevelNumber; // Получаем номер уровня
$LevelId = $sendUserCode->LevelId; //Получаем ID поля ввода
 

 ///////////////////////////////////////////////////////////////////////////////////// 
// Обработка команд

$command = commands(); // Функция вызова доступных команд

$commMessegeReg = "/\w+/"; // Регулярка для разбивки сообщения на части
preg_match($commMessegeReg, $text, $commMessege);  // Поиск команды в сообщении

if ($chat_id == -1001106248181) {
	$chatid = array();
	$chatid[] = $arrayFileData[4]; // Полевой чат
	$chatid[] = $arrayFileData[5]; // Штабной чат

	foreach ($chatid as $key => $value) 
	{
		$text = ltrim($textAttention, "/");
		$textSend = "🅰️ <b>Attention! Important information!</b> ‼️\n $text";
		$data = array(
			'text' => $textSend,
			'chat_id' => $value,
			'parse_mode' => 'HTML',
		);
		requestToTelegram($data);
	}
} 

elseif (in_array($text, $command)) {
	userRequestCommand($text, $chat_id);
} 
elseif ($commMessege[0] == 'loc') {
	$adress = ltrim($text, "/loc");
	locator($adress, $chat_id);
} 
elseif ($commMessege[0] == 'cesar') {
	$cesarText = ltrim($text, "/cesar");
	cesar($cesarText, $chat_id);
} 
elseif ($onOffBonus == 'on') {
	sendUserCode($text, $chat_id, $LevelNumber, $LevelId);
} 
elseif ($onOffBonus == 'bonus') {
	sendUserBonusCode($text, $chat_id, $LevelNumber, $LevelId);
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
    teleToLog($sendUserCode);
*/
 // Логирование   
 /////////////////////////////////////////////////////////////////////////////////////


?>