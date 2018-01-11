<?php

// Получаем обработчик с функциями // Установка токена
		include_once('config/telegramConfig.php');
		include_once('function/userRequestCommand.php');
		include_once('function/userRequestCode.php');
		include_once('function/requestToTelegram.php');
		include_once('function/requestToTelegramSendPhoto.php');
		include_once('function/sectorsCount.php');
		include_once('function/sectorsOpenCount.php');
		include_once('function/command.php');
		include_once('function/testValidityCode.php');
		include_once('function/locator.php');
		include_once('function/sendAdressCoordinates.php');
		include_once('script/autorise.php');

// Принимаем запрос от бота(то что напишет в чате пользователь)
		$content = file_get_contents('php://input');
		$update = json_decode($content);
		$chat_id = $update->message->chat->id;
		$text = $update->message->text;
		$text = trim($text);
		$text = mb_strtolower($text, 'UTF-8');

		$textAttention = $update->message->text;

		$newUser = $update->message->new_chat_participant->first_name;
		$exitUser = $update->message->left_chat_participant->first_name;


/**
 
		include_once('classes/telegramUpdate.php');

		$telegramUpdate = new telegramUpdate();
		$telegramUpdate->setUpdate($update);
		$telegramUpdate->setChat_id($chat_id);
		$telegramUpdate->setText($text);
		$telegramUpdate->setTextAttention($textAttention);
		$telegramUpdate->setNewUser($newUser);
		$telegramUpdate->setExitUser($exitUser);

*/


/////////////////////////////////////////////////////////////////////////////////////
		$configFile = file_get_contents('files/config.txt'); // On / Off для отправки кодов
		$arrayFileData = 'files/data.txt';
        $arrayFileData = file($arrayFileData, FILE_IGNORE_NEW_LINES); // Чтение из файла

///////////////////////////////////////////////////////////////////////////////////// 

        $json = curl_get($arrayFileData[2]); // Получение json обьекта 
        $json = json_decode($json);

/////////////////////////////////////////////////////////////////////////////////////  

		$command = commands(); // Функция вызова доступных команд

		$locateReg = "/\w+/"; // Регулярка поиска loc в тексте
		preg_match($locateReg, $text, $loc);  // Поиск loc в сообщении

		if ($chat_id == -1001106248181) {
			$chatid = array();
			$chatid[] = $arrayFileData[4]; // Полевой чат
			$chatid[] = $arrayFileData[5]; // Штабной чат

			foreach ($chatid as $key => $value) {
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
			userRequestCommand($text, $chat_id);
		} elseif ($loc[0] == 'loc') {
			$adress = ltrim($text, "/loc");
			locator($adress, $chat_id);
		} elseif ($configFile == 'on') {
			userRequestCode($text, $chat_id);
		} elseif ($configFile == 'bonus') {
			userRequestBonusCode($text, $chat_id);
		} 
		exit();




?>