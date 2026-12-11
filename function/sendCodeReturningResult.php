<?php

function sendCodeReturningResult($postCode, $url, $agent = null)
{
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_POST => 1,
        CURLOPT_HEADER => 0,
        CURLOPT_USERAGENT => HEADER_CODE_SEND, // Браузер
        CURLOPT_POSTFIELDS => $postCode, // Массив: номер уровня, id и код из чата
        CURLOPT_COOKIEFILE => __DIR__ . '/../files/cookies.txt',
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 15,
    ));
    $resultCodeCorrect = curl_exec($curl); // cURL запрос
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    return $status === 200 ? $resultCodeCorrect : false;
    
}

?>