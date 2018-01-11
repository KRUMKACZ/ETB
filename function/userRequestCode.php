<?php

function userRequestCode($text, $chat_id) {

    global $arrayFileData;
    $json = curl_get($arrayFileData[2]);
    $json = json_decode($json);
    $LevelNumber = $json->Level->Number;
    $LevelId = $json->Level->LevelId;

    $codeTelegram = ltrim($text, "/"); // Содержит чистый код полученый из телеграм
    $codee = "LevelId=$LevelId&LevelNumber=$LevelNumber&LevelAction.Answer=$codeTelegram";
    $postCode = $codee;
    $agent = 'Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; Trident/4.0)';
    $url = $arrayFileData[6];

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_POST => 1,
        CURLOPT_HEADER => 1,
        CURLOPT_USERAGENT => $agent,
        CURLOPT_POSTFIELDS => $postCode,
        CURLOPT_COOKIEFILE => realpath('files/cookies.txt'),
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_TIMEOUT => 2,
    ));
    $out = curl_exec($curl);
    curl_close($curl);

    testValidityCode($chat_id, $codeTelegram); //Функция ответа валидности кода
    exit();

}


?>