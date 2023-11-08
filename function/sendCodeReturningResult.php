<?php

function sendCodeReturningResult($postCode, $url, $agent) 
{
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_POST => 1,
        CURLOPT_HEADER => 0,
        CURLOPT_USERAGENT => HEADER_CODE_SEND, // Браузер
        CURLOPT_POSTFIELDS => $postCode, // Массив: номер уровня, id и код из чата
        CURLOPT_COOKIEFILE => realpath('files/cookies.txt'),
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_FOLLOWLOCATION => 1,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 15,
    ));
    $resultCodeCorrect = curl_exec($curl); // cURL запрос
    curl_close($curl); // Выход из cURL 
    return $resultCodeCorrect; // Возврат ответа
    
}

?>