<?php

function testValidityCode($chat_id, $codeTelegram) {

    global $arrayFileData;
    $json = curl_get($arrayFileData[2]);
    $json = json_decode($json);
    $SectorsCount = sectorsCount($json);
    $IsCorrectAnswer = $json->Level->MixedActions[0]->IsCorrect; 
    $Answer = $json->Level->MixedActions[0]->Answer;

    if ($IsCorrectAnswer == true) {
        $code_true = "✅ Код <b>\"$codeTelegram\"</b> зашел! Красавчик! <b>$SectorsCount</b>";
        $data = array(
            'text' => $code_true,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    } 

    else {
        $code_false = "⛔️ Код <b>\"$codeTelegram\"</b> херня! Ищи еще! <b>$SectorsCount</b>";
        $data = array(
            'text' => $code_false,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }
    exit();
    /*
    $IsCorrectAnswer = $json->EngineAction->LevelAction->IsCorrectAnswer; 
    $BonusAction = $json->EngineAction->BonusAction->IsCorrectAnswer;
    */
}

?>