<?php
set_time_limit(0);

// Получаем обработчик с функциями // Установка токена
		include_once('config/telegram_config.php');
		include_once('function/telegram_bot.php');
		include_once('script/simple_html_dom.php');
		include_once('script/autorise.php');

// Принимаем запрос от бота(то что напишет в чате пользователь)
		$content = file_get_contents('php://input');
		$update = json_decode($content, TRUE);

		$chat_id = $update['message']['chat']['id'];

		$text = $update['message']['text'];
		$text_caps = $update['message']['text'];
		$text = trim($text);
		$text = mb_strtolower($text, 'UTF-8');

		$newUser = $update["message"]["new_chat_participant"]["first_name"];
		$exitUser = $update["message"]["left_chat_participant"]["first_name"];

/////////////////////////////////////////////////////////////////////////////////////

		$arrayData = 'files/data.txt';
		$linkGame = file($arrayData, FILE_IGNORE_NEW_LINES);

/////////////////////////////////////////////////////////////////////////////////////

		$config_file = file_get_contents('files/config.txt'); // On / Off для отправки кодов

///////////////////////////////////////////////////////////////////////////////////// 

		$command = array();
		$command[] = '/start';
		$command[] = '/info';
		$command[] = '';
		$command[] = '/help';
		$command[] = '/chatid';
		$command[] = '/abc';
		$command[] = '/abcrus';
		$command[] = '/morse';
		$command[] = '/braille';
		$command[] = '/mendeleev';
		$command[] = '/gdoc';
		$command[] = '/avatar';
		$command[] = '/codesend_on';
		$command[] = '/codesend_off';
		$command[] = '/codesend_bonus';
		$command[] = '/покажи сиськи';

		$command[] = '/start@entelebot';
		$command[] = '/info@entelebot';
		$command[] = '/help@entelebot';
		$command[] = '/chatid@entelebot';
		$command[] = '/abc@entelebot';
		$command[] = '/abcrus@entelebot';
		$command[] = '/morse@entelebot';
		$command[] = '/braille@entelebot';
		$command[] = '/mendeleev@entelebot';
		$command[] = '/gdoc@entelebot';
		$command[] = '/avatar@entelebot';
		$command[] = '/codesend_on@entelebot';
		$command[] = '/codesend_off@entelebot';
		$command[] = '/codesend_bonus@entelebot';

		if ($chat_id == -1001106248181) {
            $text = ltrim($text_caps, "/");
$textSend = "🅰️ <b>Attention! Important information!</b> ‼️

$text";
			$chatid = $linkGame[4];
			$data = array(
				'text' => $textSend,
				'chat_id' => $chatid,
				'parse_mode' => 'HTML',
			);
			requestToTelegram($data);
		} elseif (in_array($text, $command)) {
			userRequestCommand($text, $chat_id);
		} elseif ($config_file == 'on') {
			userRequestCode($text, $chat_id);
		} elseif ($config_file == 'bonus') {
			userRequestBonusCode($text, $chat_id);
		}
		

?>