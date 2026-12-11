<?php

include_once '../config/brauserConfig.php';
$fileData = '../files/data.txt';
$fileDataArray = is_readable($fileData) ? file($fileData, FILE_IGNORE_NEW_LINES) : []; // Вносим данный из файла в массив
if (empty($fileDataArray[6])) {
    return;
}
$url = $fileDataArray[6]; // Получаем ссылку на Json движка из массива

$request = curl_init('http://etb/script/proxy.php');

curl_setopt_array($request, array(
    CURLOPT_URL => $url,
    CURLOPT_HTTPHEADER => HEADER_BRAUSER,
    CURLOPT_COOKIEFILE => realpath('../files/cookies.txt'),

));

curl_exec($request);

// Дописать прокси для зеркала
