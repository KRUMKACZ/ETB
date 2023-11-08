<?php
include_once '../config/brauserConfig.php';
$fileData = '../files/data.txt';
$fileDataArray = file($fileData, FILE_IGNORE_NEW_LINES); // Вносим данный из файла в массив
$url = $fileDataArray[6]; // Получаем ссылку на Json движка из массива

function curl_get($url) {

	global $headers;

	$curl = curl_init(); 
	curl_setopt_array($curl, array(
		CURLOPT_URL => $url,
		CURLOPT_HTTPHEADER => HEADER_BRAUSER,
		CURLOPT_TIMEOUT => 15,
		CURLOPT_COOKIEFILE => realpath('../files/cookies.txt'),
		CURLOPT_RETURNTRANSFER => 1,
		CURLOPT_HEADER => 0,
		CURLOPT_VERBOSE => True,
	));
	$result = curl_exec($curl); 
	
	$info = curl_getinfo($curl);
	echo 'Запрос обработан за: ' . $info['total_time'] . ' сек. Ссылка запроса: ' . $info['url'];
	return $result; 
}

	$res = curl_get($url);
	echo $res;
?>
<!--<script src="../js/timer.js"></script>


