<?php
function curl_get($url) {
	$curl = curl_init(); 
	curl_setopt($curl, CURLOPT_URL, $url);
	$headers = array();
	$headers[] = 'User-Agent: Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; Trident/4.0)';
	curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
	curl_setopt($curl, CURLOPT_FAILONERROR, 1);
	curl_setopt($curl, CURLOPT_TIMEOUT, 2);
	curl_setopt($curl, CURLOPT_COOKIEFILE, realpath('../files/cookies.txt'));
	curl_setopt ($curl, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1); 
	$result = curl_exec($curl); 
	curl_close($curl); 
	return $result; 
}
?>





