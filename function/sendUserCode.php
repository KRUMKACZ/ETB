<?php

function sendUserCode($text, $chat_id) 
{   
    global $arrayFileData;
     $codeTelegram = ltrim($text, "/"); // Содержит чистый код полученый из телеграм
     $json = curl_get($arrayFileData[2]); // Обращаемся к движку
     $json = json_decode($json); // Декодируем джайсон
     $LevelNumber = $json->Level->Number; // Получаем номер уровня
     $LevelId = $json->Level->LevelId; //Получаем ID поля ввода

     $postCode = [ 
         'LevelId' => $LevelId,
         'LevelNumber' => $LevelNumber,
         'LevelAction.Answer' => $codeTelegram
     ];

     $url = $arrayFileData[2]; // Ссылка для отправки кода [2] в json [6] прямая
     $agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/67.0.3396.99 Safari/537.36'; // Агент запроса

     $resultCodeCorrect = sendCodeReturningResult($postCode, $url, $agent); // Отправка кода и возврат json ответа
     $json = json_decode($resultCodeCorrect); // Декодирование ответа POST запроса
     $IsCorrectAnswer = $json->EngineAction->LevelAction->IsCorrectAnswer; // Проверка валидности кода

     $SectorsCount = sectorsCount($json); // Подсчет кол-ва закрытых/незакрытых секторов

     if ($IsCorrectAnswer == true) {
        $code_true = "✅ <b>\"$codeTelegram\"</b> <b>$SectorsCount</b>";
        $data = array(
            'text' => $code_true,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    } 
    elseif ($IsCorrectAnswer == false) {
        $code_false = "⛔️ <b>\"$codeTelegram\"</b> <b>$SectorsCount</b>";
        $data = array(
            'text' => $code_false,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }
    
   /*
   function teleToLog($log) {
        $myFile = './files/log.txt';
        $fh = fopen($myFile, 'a') or die('can\'t open file');
        if ((is_array($log)) or (is_object($log)) or $log) {
            $updateArray = print_r($log, TRUE);
            fwrite($fh, $updateArray . "\n");
        } else {
            fwrite($fh, $log . "Лог пуст!" . "\n");
        }
        fclose($fh);
    }
    teleToLog($json);
    */

exit();
}

?>