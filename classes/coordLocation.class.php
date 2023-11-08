<?php

/**
 * 
 */
class coordLocation
{
	private $url = "http://geocode-maps.yandex.ru/1.x/?format=json&geocode=";
	public $coordinates;
	
	public function __construct()
	{

	}

	public function getСoordinates($adress) {
		$geoUrl = $this->url.$adress;
		$json = file_get_contents($geoUrl);
		$json = json_decode($json);
		$coordinates = $json->response->GeoObjectCollection->featureMember[0]->GeoObject->Point->pos;
		$coordinates = explode(" ", $coordinates);
		$coordinates = $coordinates[1]." ".$coordinates[0];

		if (!$coordinates) {
			$coordinates = "Координаты не найдены!";
		}
		$this->coordinates = $coordinates;
	}
}

?>