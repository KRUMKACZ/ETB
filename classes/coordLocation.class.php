<?php

/**
 * 
 */
class coordLocation
{
	private $url = "https://geocode-maps.yandex.ru/1.x/?format=json&geocode=";
	public $coordinates;
	
	public function __construct()
	{

	}

	public function getСoordinates($adress) {
        $this->coordinates = 'Координаты не найдены!';
        $curl = curl_init($this->url . rawurlencode($adress));
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
        $raw = curl_exec($curl);
        $json = is_string($raw) ? json_decode($raw) : null;
        $point = $json->response->GeoObjectCollection->featureMember[0]->GeoObject->Point->pos ?? null;
        if (is_string($point) && preg_match('/^(-?[\d.]+)\s+(-?[\d.]+)$/D', trim($point), $m)) {
            $this->coordinates = $m[2] . ' ' . $m[1];
        }
	}
}

?>