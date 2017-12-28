<?php

function sendAdressCoordinates($coordinates, $chat_id) {
	$data = array(
		'text' =>  $coordinates,
		'chat_id' => $chat_id,
		'parse_mode' => 'HTML',
	);
	requestToTelegram($data);
}

?>