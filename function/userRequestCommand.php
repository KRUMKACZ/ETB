<?php

function userRequestCommand($text, $chat_id) {

    global $newUser, $exitUser, $json;

    $alphabetNumbers = array();
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/06/16/abc_rus2bc0c.jpg';
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/06/16/abc.jpg';
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/07/27/morze_code.jpg';
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/07/27/braille.jpg';
    $alphabetNumbers[] = 'http://fotohost.by/images/2017/07/27/tableMendeleev.jpg';


    switch ($text) {

        case '/start': // Запуск бота (в разработке) работате по умолчанию
        case '/start@'.NAME_BOT:
        $start = 'Привет! <b>EnTeleBot</b> запущен!';
        $data = array(
            'text' => $start,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/info': // Информация по игре
        case '/info@'.NAME_BOT:
        $info = "⚠️ Всем привет! Игра <b>[ Точки для мЕломаNов 2 ]</b>";
        $data = array(
            'text' => $info,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/help': // Помощь
        case '/help@'.NAME_BOT:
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
    /codesendOn - включить отправку кодов из чата
    /codesendOff - выключить отправку кодов из чата
    /codesendBonus - отправка в бонусный сектор
    /loc + Адрес - координаты обьекта (/loc Гродно Советская 1)
    /openSectors - незакрытые сектора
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
        case '/chatid@'.NAME_BOT:
        $data = array(
            'text' => $chat_id,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/abcrus':
        case '/abcrus@'.NAME_BOT:
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[0],
        );
        requestToTelegramSendPhoto($data);
        break;


        case '/abc':
        case '/abc@'.NAME_BOT:
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[1],
        );
        requestToTelegramSendPhoto($data);
        break;

        case '/morse':
        case '/morse@'.NAME_BOT:
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[2],
        );
        requestToTelegramSendPhoto($data);
        break;

        case '/braille':
        case '/braille@'.NAME_BOT:
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[3],
        );
        requestToTelegramSendPhoto($data);
        break;

        case '/mendeleev':
        case '/mendeleev@'.NAME_BOT:
        $data = array(
            'chat_id' => $chat_id,
            'photo' => $alphabetNumbers[4],
        );
        requestToTelegramSendPhoto($data);
        break;


        case '/gdoc':
        case '/gdoc@'.NAME_BOT:
        $gdoc = 'https://goo.gl/bWJai8';
        $data = array(
            'text' => $gdoc,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/avatar':
        case '/avatar@'.NAME_BOT:
        $avatarAvatar = array(
            'Sagent [1]' => 'http://fotohost.by/images/2017/06/10/1010e8.jpg',
            'Allonso [2]' => 'http://fotohost.by/images/2017/06/10/2.2.jpg',
            'Rast [3]' => 'http://fotohost.by/images/2017/06/10/3.2.jpg',
            'Ox [4]' => 'http://fotohost.by/images/2017/06/10/4.2.jpg',
            'Натик [5]' => 'http://fotohost.by/images/2017/06/10/5.2.jpg'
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


        case '/codesendon':
        case '/codesendon@'.NAME_BOT:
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


        case '/codesendoff':
        case '/codesendoff@'.NAME_BOT:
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


        case '/codesendbonus':
        case '/codesendbonus@'.NAME_BOT:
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


        case '/opensectors':
        case '/opensectors@'.NAME_BOT:
        $sectorsOpenCount = sectorsOpenCount($json);
        $data = array(
            'text' => $sectorsOpenCount,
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

?>