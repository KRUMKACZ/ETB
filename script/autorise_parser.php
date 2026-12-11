<?php

$headers = array();
$headers[] = 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/70.0.3538.102 Safari/537.36';
$headers[] = 'Accept-Language: ru';
$headers[] = 'Connection: Keep-Alive';

function curl_get($url) {

	global $headers;

	$curl = curl_init(); 
	curl_setopt_array($curl, array(
		CURLOPT_URL => $url,
		CURLOPT_HTTPHEADER => $headers,
		CURLOPT_FAILONERROR => 1,
		CURLOPT_TIMEOUT => 2,
		CURLOPT_COOKIEFILE => realpath('../files/cookies.txt'),
		CURLOPT_RETURNTRANSFER => 1,
		CURLOPT_SSL_VERIFYPEER => 0, // Отключаем проверку SSL-сертификата
        CURLOPT_SSL_VERIFYHOST => 0  // Отключаем проверку имени хоста
	));
	$result = curl_exec($curl); 
	return $result; 
}
?>





