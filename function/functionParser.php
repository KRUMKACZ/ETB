<?php 
function sendLevelInChat($text, $chatId, $levelText) {
	$data = array(
		'text' =>  $levelText,
		'chat_id' => $chatId,
		'parse_mode' => 'HTML',
	);
	requestToTelegram($data);
}

function sendTaskInChat($text, $chatId, $textTask) {
	$data = array(
		'text' =>  $textTask,
		'chat_id' => $chatId,
		'parse_mode' => 'HTML',
	);
	requestToTelegram($data);
}

function sendCoordinatesInChat($text, $chatId, $coordinates) {
	$data = array(
		'text' =>  $coordinates,
		'chat_id' => $chatId,
		'parse_mode' => 'HTML',
	);
	requestToTelegram($data);
}

/*  --  --  */
function sendPhotoInChat($text, $chatId, $imgosn) {
	$data = array(
		'chat_id' => $chatId,
		'photo' => $imgosn,
	);
	requestToTelegramSendPhoto($data);
}

?>