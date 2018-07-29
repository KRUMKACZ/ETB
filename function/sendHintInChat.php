<?php 

function sendHintInChat($chatId, $hintText) {
	$data = array(
		'text' =>  $hintText,
		'chat_id' => $chatId,
		'parse_mode' => 'HTML',
	);
	requestToTelegram($data);
}

?>