<?php

$headers = array();
$headers[] = 'Accept-Language: ru';
$headers[] = 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/67.0.3396.99 Safari/537.36';
//$headers[] = 'User-Agent: Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; Trident/4.0)';
$headers[] = 'Connection: Keep-Alive';

function curl_get($url) {

	global $headers;

	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => $url,
		CURLOPT_HTTPHEADER => $headers,
		CURLOPT_FAILONERROR => 1,
		CURLOPT_TIMEOUT => 15,
		CURLOPT_COOKIEFILE => realpath($_SERVER['DOCUMENT_ROOT'].'/files/cookies.txt'),
		CURLOPT_RETURNTRANSFER => 1,
	));
	$result = curl_exec($curl);
	return $result;
}
?>






