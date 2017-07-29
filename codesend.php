<?php
set_time_limit(0);

// Установка токена
		define('BOT_TOKEN', '337974287:AAH_v-_BRQ3xUZE9jQU53qeWFed6DjhRlYE'); //меняете на свой
		define('API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');

// Получаем обработчик с функциями
		include_once('function/telegram_bot.php');
		include_once('script/simple_html_dom.php');
		include_once('script/autorise.php');

// Принимаем запрос от бота(то что напишет в чате пользователь)
		$content = file_get_contents('php://input');
		$update = json_decode($content, TRUE);

		$chat_id = $update['message']['chat']['id'];

		$text = $update['message']['text'];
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
		$command[] = '/абв';
		$command[] = '/morse';
		$command[] = '/braille';
		$command[] = '/mendeleev';
		$command[] = '/gdoc';
		$command[] = '/avatar';
		$command[] = '/codesend_on';
		$command[] = '/codesend_off';
		$command[] = '/codesend_bonus';

		if (in_array($text, $command)) {
			userRequestCommand($text, $chat_id);
		} elseif ($config_file == 'on') {
			userRequestCode($text, $chat_id);
		} elseif ($config_file == 'bonus') {
			userRequestBonusCode($text, $chat_id);
		}
?>