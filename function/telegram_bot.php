<?php

function userRequestCommand($text, $chat_id) {

    global $newUser, $exitUser, $linkGame;

    $alphabetNumbers = array();
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/06/16/abc_rus2bc0c.jpg';
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/06/16/abc.jpg';
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/07/27/morze_code.jpg';
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/07/27/braille.jpg';
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/07/27/tableMendeleev.jpg';


    switch ($text) {

        case '/start': // Запуск бота (в разработке) работате по умолчанию
        case '/start@entelebot':
        $start = 'Привет! <b>EnTeleBot</b> запущен!';
        $data = array(
            'text' => $start,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/info': // Информация по игре
        case '/info@entelebot':
        $info = "⚠️ Всем привет! Игра <b>[ Межрегиональная игра «The Game» Night City 14 лет! ]</b>";
        $data = array(
            'text' => $info,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/help': // Помощь
        case '/help@entelebot':
$help = "<b>Доступные команды:</b> 
/start - запуск бота
/info - информация по игре 
/help - справка
/gdoc - гуглдок 
/abc - En - алфавит с нумерацией
/abcRus - Rus - алфавит с нумерацией
/morse - азбука Мозре
/braille - азбука Брайля
/mendeleev - таблица Менделеева
/codesend_on - включить отправку кодов из чата
/codesend_off - выключить отправку кодов из чата
/codesend_bonus - отправка в бонусный сектор
/chatid - ID чата
/avatar - авы для поля";
        $data = array(
         'text' => $help,
          'chat_id' => $chat_id,
          'parse_mode' => 'HTML',
            );
            requestToTelegram($data);
        break;


        case '': // Приветствие при добавлении пользователя
        if ($newUser == "") {
            $newUserHello = "Пока <b>$exitUser</b>! Мы запомнили тебя 3.14ор!";
            $data = array(
                'text' => $newUserHello,
                'chat_id' => $chat_id,
                'parse_mode' => 'HTML',
            );
            requestToTelegram($data);
        } else {
            $newUserHello = "Привет <b>$newUser</b>!";
            $data = array(
                'text' => $newUserHello,
                'chat_id' => $chat_id,
                'parse_mode' => 'HTML',
            );
            requestToTelegram($data);
        }
        break;


        case '/chatid': // Возвтращение ID чата
        case '/chatid@entelebot':
        $data = array(
            'text' => $chat_id,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/abcrus':
        case '/abcrus@entelebot':
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[0],
        );
        requestToTelegramSendPhoto($data);
        break;


        case '/abc':
        case '/abc@entelebot':
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[1],
        );
        requestToTelegramSendPhoto($data);
        break;

        case '/morse':
        case '/morse@entelebot':
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[2],
        );
        requestToTelegramSendPhoto($data);
        break;

        case '/braille':
        case '/braille@entelebot':
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[3],
        );
        requestToTelegramSendPhoto($data);
        break;

        case '/mendeleev':
        case '/mendeleev@entelebot':
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[4],
        );
        requestToTelegramSendPhoto($data);
        break;


        case '/gdoc':
        case '/gdoc@entelebot':
        $gdoc = 'https://goo.gl/K4h4KV';
        $data = array(
            'text' => $gdoc,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/avatar':
        case '/avatar@entelebot':
        $avatarAvatar = array(
            'Драйвер [1]' => 'http://fotohost.by/images/2017/06/10/1010e8.jpg',
            'Поле [2]' => 'http://fotohost.by/images/2017/06/10/2.2.jpg',
            'Поле [3]' => 'http://fotohost.by/images/2017/06/10/3.2.jpg',
            'Поле [4]' => 'http://fotohost.by/images/2017/06/10/4.2.jpg',
            'Поле [5]' => 'http://fotohost.by/images/2017/06/10/5.2.jpg'
        );

        foreach ($avatarAvatar as $key => $value) {
            $data = array(
                'chat_id' => $chat_id,
                'photo' => $value,
                'caption' => $key,
            );
            requestToTelegramSendPhoto($data);
        }
        break;


        case '/codesend_on':
        case '/codesend_on@entelebot':
        $command = "on";
        $config = 'files/config.txt';
        $fh = fopen($config, "w+");
        $success = fwrite($fh, $command);
        fclose($fh);

        $codesend_on = '⚠️ Отправка кодов из чата <b>ВКЛЮЧЕНА</b>!';
        $data = array(
            'text' => $codesend_on,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/codesend_off':
        case '/codesend_off@entelebot':
        $command = "off";
        $config = 'files/config.txt';
        $fh = fopen($config, "w+");
        $success = fwrite($fh, $command);
        fclose($fh);

        $codesend_off = '❌ Отправка кодов из чата <b>ВЫКЛЮЧЕНА</b>!';
        $data = array(
            'text' => $codesend_off,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/codesend_bonus':
        case '/codesend_bonus@entelebot':
        $command = "bonus";
        $config = 'files/config.txt';
        $fh = fopen($config, "w+");
        $success = fwrite($fh, $command);
        fclose($fh);

        $codesend_bonus = '⚠️ Отправка в <b>БОНУСНЫЙ</b> сектор <b>ВКЛЮЧЕНА</b>!';
        $data = array(
            'text' => $codesend_bonus,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;

        case '/покажи сиськи':
        $data = array(
            'chat_id' => $chat_id,
            'photo' => "http://memesmix.net/media/created/jm4thw.jpg",
        );
        requestToTelegramSendPhoto($data);
        break;
    }
}

/*  --  --  */

function userRequestCode($text, $chat_id) {

    global $linkGame;

    $level_db = file_get_contents('files/level.txt');
    $levelid_db = file_get_contents('files/levelid.txt');

    $trimmed_cod_tel = ltrim($text, "/"); // Содержит чистый код полученый из телеграм
    $codee = "LevelId=$levelid_db&LevelNumber=$level_db&LevelAction.Answer=$trimmed_cod_tel";
    $postCode = $codee;
    $agent = 'Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; Trident/4.0)';
    $url = $linkGame[2];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_USERAGENT, $agent);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_HEADER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postCode);
    curl_setopt($ch, CURLOPT_COOKIEFILE, realpath('files/cookies.txt'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    $out = curl_exec($ch);
    curl_close($ch);

    $html = curl_get($url);
    $dom = str_get_html($html);
    $code_valide = $dom->find('.pane');
    $content = $dom->find('.content');

    foreach ($code_valide as $code_en) {
        $code_val = $code_en->find('ul.history span.color_correct', 0)->plaintext;
        $code_val_bon = $code_en->find('ul.history li.correct span.color_bonus', 0)->plaintext;

        $code_no_val = $code_en->find('ul.history span', 0)->plaintext;

        $code_val = trim($code_val);
        $code_val_bon = trim($code_val_bon);

        $code_no_val = trim($code_no_val);

        if ($code_val == "" or $code_val != $trimmed_cod_tel or $code_val == FALSE) {
            $code_val = $code_en->find('ul.history span.color_bonus', 0)->plaintext;
        }
    }

    foreach ($content as $sectors_en) {
        $sectorFinish = $sectors_en->find('span.color_sec', 0)->plaintext;
    } // Кол-во секторов


    switch ($trimmed_cod_tel) {
        case $code_val:
        $code_true = "✅ Код <b>\"$trimmed_cod_tel\"</b> зашел! Красавчик! <b>$sectorFinish</b>";
        $data = array(
            'text' => $code_true,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;

        case $code_val_bon:
        $code_true = "✅ Код <b>\"$trimmed_cod_tel\"</b> зашел! Красавчик!";
        $data = array(
            'text' => $code_true,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;

        case $code_no_val:
        $code_false = "⛔️ Код <b>\"$trimmed_cod_tel\"</b> херня! Ищи еще! <b>$sectorFinish</b>";
        $data = array(
            'text' => $code_false,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;
    }
}

/*  --  --  */

function userRequestBonusCode($text, $chat_id) {

    global $linkGame;

    $level_db = file_get_contents('files/level.txt');
    $levelid_db = file_get_contents('files/levelid.txt');

    $trimmed_cod_tel = ltrim($text, "/"); // Содержит чистый код полученый из телеграм
    $codee = "LevelId=$levelid_db&LevelNumber=$level_db&BonusAction.Answer=$trimmed_cod_tel";
    $postCode = $codee;
    $agent = 'Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; Trident/4.0)';
    $url = $linkGame[2];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_USERAGENT, $agent);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_HEADER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postCode);
    curl_setopt($ch, CURLOPT_COOKIEFILE, realpath('files/cookies.txt'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    $out = curl_exec($ch);
    curl_close($ch);

    $html = curl_get($url);
    $dom = str_get_html($html);
    $code_valide = $dom->find('.pane');

    foreach ($code_valide as $code_en) {
        $code_val = $code_en->find('ul.history span.color_correct', 0)->plaintext;
        $code_val_bon = $code_en->find('ul.history li.correct span.color_bonus', 0)->plaintext;

        $code_no_val = $code_en->find('ul.history span', 0)->plaintext;

        $code_val = trim($code_val);
        $code_val_bon = trim($code_val_bon);

        $code_no_val = trim($code_no_val);

        if ($code_val == "" or $code_val != $trimmed_cod_tel or $code_val == FALSE) {
            $code_val = $code_en->find('ul.history span.color_bonus', 0)->plaintext;
        }
    }

    switch ($trimmed_cod_tel) {
        case $code_val_bon:
        $code_true = "✅ Код <b>\"$trimmed_cod_tel\"</b> зашел! Красавчик!";
        $data = array(
            'text' => $code_true,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;

        case $code_no_val:
        $code_false = "⛔️ Код <b>\"$trimmed_cod_tel\"</b> херня! Ищи еще!";
        $data = array(
            'text' => $code_false,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;
    }
}

/*  --  --  */
/*
    function teleToLog($log) {
    $myFile = 'log.txt';
    $fh = fopen($myFile, 'a') or die('can\'t open file');
    if ((is_array($log)) || (is_object($log))) {
        $updateArray = print_r($log, TRUE);
        fwrite($fh, $updateArray . "\n");
    } else {
        fwrite($fh, $log . "\n");
    }
    fclose($fh);
}*/

/*  --  --  */

function requestToTelegram($data, $type = 'sendMessage') {
    if ($curl = curl_init()) {
        curl_setopt($curl, CURLOPT_URL, API_URL . $type);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($curl, CURLOPT_POST, TRUE);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        curl_exec($curl);
        curl_close($curl);
    }
}

/*  --  --  */

function requestToTelegramSendPhoto($data, $type = 'sendPhoto') {
    if ($curl = curl_init()) {
        curl_setopt($curl, CURLOPT_URL, API_URL . $type);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($curl, CURLOPT_POST, TRUE);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        curl_exec($curl);
        curl_close($curl);
    }
}

?>