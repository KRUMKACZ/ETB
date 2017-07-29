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

function requestToTelegram($data, $type = 'sendMessage') {
	if ($curl = curl_init()) {
		curl_setopt($curl, CURLOPT_URL, API_URL . $type);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
		curl_setopt($curl, CURLOPT_POST, TRUE);
		curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
		curl_exec($curl);
		curl_close($curl);
	}
}

/*  --  --  */
function sendPhotoInChat($text, $chatId, $imgosn) {
	$data = array(
		'chat_id' => $chatId,
		'photo' => $imgosn,
		);
	requestToTelegramSendPhoto($data);
}

function requestToTelegramSendPhoto($data, $type = 'sendPhoto') {
	if ($curl = curl_init()) {
		curl_setopt($curl, CURLOPT_URL, API_URL . $type);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
		curl_setopt($curl, CURLOPT_POST, TRUE);
		curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
		curl_exec($curl);
		curl_close($curl);
	}
}


?>