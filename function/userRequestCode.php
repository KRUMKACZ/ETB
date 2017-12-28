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

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_HEADER, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, $agent);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postCode);
    curl_setopt($ch, CURLOPT_COOKIEFILE, realpath('files/cookies.txt'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    $out = curl_exec($ch);
    curl_close($ch);

    testValidityCode($chat_id, $codeTelegram); //Функция ответа валидности кода
    exit();

}

?>