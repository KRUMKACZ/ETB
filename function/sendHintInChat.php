<?php 
function sendHintInChat($chatId, $levelText) {
	$data = array(
		'text' =>  $levelText,
		'chat_id' => $chatId,
		'parse_mode' => 'HTML',
	);
	requestToTelegram($data);
}


?>