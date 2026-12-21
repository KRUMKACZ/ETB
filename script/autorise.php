<?php
require_once __DIR__ . '/../function/panelCookies.php';

function curl_get($url) {
	$curl = curl_init();
    if (!etbLoadCookies($curl,$url)) return false;
	curl_setopt_array($curl, array(
		CURLOPT_URL => $url,
		CURLOPT_HTTPHEADER => HEADER_BRAUSER,
		CURLOPT_TIMEOUT => 2,
		CURLOPT_RETURNTRANSFER => 1,
		CURLOPT_FOLLOWLOCATION => 1 // Разрешить переход по редиректу
	));
	$result = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    return $status === 200 ? $result : false;
}
