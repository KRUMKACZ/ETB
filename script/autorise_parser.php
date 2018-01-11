<?php

$headers = array();
$headers[] = 'User-Agent: Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; Trident/4.0)';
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
	));
	$result = curl_exec($curl); 
	return $result; 
}
?>





