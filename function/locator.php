<?php

function locator($adress, $chat_id) {
	$url = "http://geocode-maps.yandex.ru/1.x/?format=json&geocode=".$adress;
	$json = file_get_contents($url);
	$json = json_decode($json);
	$coordinates = $json->response->GeoObjectCollection->featureMember[0]->GeoObject->Point->pos;
	$coordinates = explode(" ", $coordinates);
	$coordinates = $coordinates[1]." ".$coordinates[0];

	if (!$coordinates) {
		$coordinates = "Координаты не найдены!";
	}
	sendAdressCoordinates($coordinates, $chat_id);
}

?>
