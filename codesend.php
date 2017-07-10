<?php
set_time_limit(0);

    // Установка токена
    $botToken = "337974287:AAH_v-_BRQ3xUZE9jQU53qeWFed6DjhRlYE";
    $website = "https://api.telegram.org/bot".$botToken;

    // Получаем запрос от Telegram 

    $content = file_get_contents("php://input");
    $update = json_decode($content, TRUE);
 
    // Получаем внутренний номер чата Telegram и команду, введённую пользователем в   чате 

    $chatid = $update["message"]["chat"]["id"];
    $text = $update["message"]["text"];
    $newUser = $update["message"]["new_chat_participant"]["first_name"];
    $exitUser = $update["message"]["left_chat_participant"]["first_name"];

/////////////////////////////////////////////////////////////////////////////////////

    include_once('script/simple_html_dom.php');
    include_once('script/autorise.php');
    $link_game = 'files/data.txt';
    $array = file($link_game, FILE_IGNORE_NEW_LINES);

/////////////////////////////////////////////////////////////////////////////////////

    $config_file = file_get_contents('files/config.txt');
   
/////////////////////////////////////////////////////////////////////////////////////

    // Пример обработки команды /start
    if ($text == '/start') {
        $start = 'Привет! <b>EnTeleBot</b> запущен!';
       // Отправляем сформированное сообщение обратно в Telegram пользователю   
        file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$start);
    } 

    if ($text == "/info") {
        $info = "⚠️ Всем привет!%0AИгра <a href=\"http://nightcity.en.cx/GameDetails.aspx?gid=58555\">[JourENy Crazy Frog]</a>%0AСтарт: 10.06.17 20:30 по мск.%0A%0AПо традиции в чате ничего не пишем до игры, что бы все и все смогли прочитать.%0AТеперь по игре: Формат СхваТочка - этим все сказано)%0A%0AВ чате будет работать <b>EnTeleBot</b>.%0A<b>Краткий манул:</b> Перед игрой Бот будет настроен и будет автоматически присылать Апы и Задания.%0A%0A❗️Хинты и время до них Бот пока отправлять не умеет. Отслеживаем в ручную!%0A%0AНедавно он научился понимать некоторые команды и главное отправлять коды в движок из чата + давать ответ о правильности кода, вот 2 необходимые команды, для его работы:%0A%0A /codesend_on - включить функцию пробития кодов из чата%0A%0A /codesend_off - выключить отправку кодов из чата, на случай ограничения ввода, что бы случайно не отправить лишнего.%0A%0AВсе отправляемые коды из чата должны начинаться с /.%0AПример: /code%0A%0A‼️ При отсутствии сети, все отправленные коды автоматически улетят в движок, при ее появлении.%0A%0A /help - показывает все доступные команды, но они для игры не нужны.";
       // Отправляем сформированное сообщение обратно в Telegram пользователю   
        file_get_contents($website."/sendmessage?disable_web_page_preview=true&chat_id=".$chatid."&parse_mode=HTML&text=".$info);
    }

   elseif  ($text == '') {

        if ($newUser == "") {
            $newUserHello = "Пока <b>$exitUser</b>!";  
            file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$newUserHello);   
        } else {
            $newUserHello = "Привет <b>$newUser</b>!";  
            file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$newUserHello);
        }
    }

    elseif ($text == "/help") {
        $help = "<b>Доступные команды:</b>%0A /start - запуск бота%0A /info - информация по игре%0A /help - справка%0A /gdoc - гуглдок%0A /abc - En - алфавит с нумерацией%0A /абв - Rus - алфавит с нумерацией%0A /codesend_on - включить отправку кодов из чата%0A /codesend_off - выключить отправку кодов из чата%0A /codesend_bonus - отправка в бонусный сектор%0A /chatid - ID чата%0A /avatar - авы для поля%0A /Покажи сиськи - показать";

        file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$help);   
    }     

    elseif  ($text == '/chatid') {
        $message_chatid = $chatid;
        file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$message_chatid);  
    } 

    elseif  ($text == '/abc') {
        $abc = 'http://fotohost.by/images/2017/06/16/abc.jpg';  
        file_get_contents($website."/sendPhoto?chat_id=".$chatid."&photo=".$abc."&caption=");   
    } 

    elseif  ($text == '/абв') {
        $abc_rus = 'http://fotohost.by/images/2017/06/16/abc_rus2bc0c.jpg';  
        file_get_contents($website."/sendPhoto?chat_id=".$chatid."&photo=".$abc_rus."&caption=");   
    } 

    elseif  ($text == '/gdoc') {
        $abc_rus = 'https://goo.gl/L46wdP';  
        file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$abc_rus);   
    } 

    elseif  ($text == '/Покажи сиськи') {
        $message_siski = 'http://memesmix.net/media/created/250/enek0j.jpg';  
        file_get_contents($website."/sendPhoto?chat_id=".$chatid."&photo=".$message_siski."&caption=");   
    } 

    elseif  ($text == '/avatar') {
        $avatarAvatar = array(
            'Капитан [Sagent]' => 'http://fotohost.by/images/2017/06/10/1010e8.jpg', 
            'Драйвер [Денис]' => 'http://fotohost.by/images/2017/06/10/2.2.jpg',
            'Штурман [Rast]' => 'http://fotohost.by/images/2017/06/10/3.2.jpg',
            '[Трой]' => 'http://fotohost.by/images/2017/06/10/4.2.jpg',
            '[Allonso]' => 'http://fotohost.by/images/2017/06/10/5.2.jpg'
            );

        foreach ($avatarAvatar as $key => $value) {
            file_get_contents($website."/sendPhoto?chat_id=".$chatid."&photo=".$value."&caption=".$key);
        }
    }

    elseif  ($text == '/codesend_on') {
        $command = "on";
        $config = 'files/config.txt';
        $fh = fopen($config, "w+");
        $success = fwrite($fh, $command);
        fclose($fh);

        $codesend_on = '⚠️ Отправка кодов из чата <b>ВКЛЮЧЕНА</b>!';  
        file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$codesend_on);   
    }

    elseif  ($text == '/codesend_off') {
        $command = "off";
        $config = 'files/config.txt';
        $fh = fopen($config, "w+");
        $success = fwrite($fh, $command);
        fclose($fh);

        $codesend_off = '❌ Отправка кодов из чата <b>ВЫКЛЮЧЕНА</b>!';  
        file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$codesend_off);   
    }

        elseif  ($text == '/codesend_bonus') {
        $command = "bonus";
        $config = 'files/config.txt';
        $fh = fopen($config, "w+");
        $success = fwrite($fh, $command);
        fclose($fh);

        $codesend_bonus = '⚠️ Отправка в бонусный сектор <b>ВКЛЮЧЕНА</b>!';  
        file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$codesend_bonus);   
    }

    elseif ($config_file == "on") {

        $level_db = file_get_contents('files/level.txt');
        $levelid_db = file_get_contents('files/levelid.txt');

        $trimmed_cod_tel = ltrim($text, "/"); // Содержит чистый код полученый из телеграм 
        $codee = "LevelId=$levelid_db&LevelNumber=$level_db&LevelAction.Answer=$trimmed_cod_tel";
        $postCode = $codee; 
        $agent = 'Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; Trident/4.0)';  
        $url = $array[2];  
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

        $html = curl_get($array[2]);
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
           case $code_val:
           $code_true = "✅ Код <b>\"$trimmed_cod_tel\"</b> зашел! Красавчик!";
           file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$code_true);
           break;

           case $code_val_bon:
           $code_true = "✅ Код <b>\"$trimmed_cod_tel\"</b> зашел! Красавчик!";
           file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$code_true);
           break;

           case $code_no_val:
           $code_false = "⛔️ Код <b>\"$trimmed_cod_tel\"</b> херня! Ищи еще!";
           file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$code_false);
           break;
       }

    }

        elseif ($config_file == "bonus") {

         $level_db = file_get_contents('files/level.txt');
         $levelid_db = file_get_contents('files/levelid.txt');

        $trimmed_cod_tel = ltrim($text, "/"); // Содержит чистый код полученый из телеграм 
        $codee = "LevelId=$levelid_db&LevelNumber=$level_db&BonusAction.Answer=$trimmed_cod_tel";
        $postCode = $codee; 
        $agent = 'Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; Trident/4.0)';  
        $url = $array[2];  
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

        $html = curl_get($array[2]);
        $dom = str_get_html($html);
        $code_valide = $dom->find('.pane');

        foreach ($code_valide as $code_en) {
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
           file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$code_true);
           break;

           case $code_no_val:
           $code_false = "⛔️ Код <b>\"$trimmed_cod_tel\"</b> херня! Ищи еще!";
           file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$code_false);
           break;
       }


    }

/*
    function teleToLog($log) {
        $myFile = 'files/log.txt';
        $fh = fopen($myFile, 'w+') or die('can\'t open file');
        if ((is_array($log)) || (is_object($log))) {
            $updateArray = print_r($log, TRUE);
            fwrite($fh, $updateArray."\n");
        } else {
            fwrite($fh, $log."\n");
        }
        fclose($fh);
    }
    
    teleToLog($update); */

?>