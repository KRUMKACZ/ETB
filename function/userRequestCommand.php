<?php

/*
help - Список доступных команд
opensectors - Показать незакрытые сектора
codesendon - отправка кодов в основное поле
codesendbonus - отправка кодов в бонусное поле
codesendoff - выключить отправку кодов из чата
*/

function userRequestCommand($text, $chat_id) {

    global $newUser, $exitUser, $jsonObj;
    $config = 'files/config.txt';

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
        $info = "⚠️ Всем привет! Информация по игре отсутствует</b>";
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
    /start - запуск бота /Отключено/
    /info - информация по игре /Отключено/
    /help - справка
    /gdoc - гуглдок /Отключено/
    /abc - En - алфавит с нумерацией
    /abcRus - Rus - алфавит с нумерацией
    /morse - азбука Мозре
    /braille - азбука Брайля
    /mendeleev - таблица Менделеева
    /codesendOn - отправка кодов в основное поле
    /codesendBonus - отправка кодов в бонусное поле
    /codesendOff - выключить отправку кодов из чата
    Получить коорды по адресу: /loc Гродно Советская 1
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
            $newUserHello = "Пока <b>$exitUser</b>! Мы запомнили тебя 3.14дор!";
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
        $gdoc = 'Гуглдок отсутствует';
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
        $fileWriteСonfig = new fWriteDb($config);
        $fileWriteСonfig->write($command);

        $codesend_on = '⚠️ <b>ВКЛЮЧЕНА</b> отправка в <b>ОСНОВНОЕ</b> поле!';
        $data = array(
            'text' => $codesend_on,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/codesendbonus':
        case '/codesendbonus@'.NAME_BOT:
        $command = "bonus";
        $fileWriteСonfig = new fWriteDb($config);
        $fileWriteСonfig->write($command);

        $codesend_bonus = '✳️ <b>ВКЛЮЧЕНА</b> отправка в <b>БОНУСНОЕ</b> поле!';
        $data = array(
            'text' => $codesend_bonus,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/codesendoff':
        case '/codesendoff@'.NAME_BOT:
        $command = "off";
        $fileWriteСonfig = new fWriteDb($config);
        $fileWriteСonfig->write($command);

        $codesend_off = '❌ Отправка кодов из чата <b>ВЫКЛЮЧЕНА</b>!';
        $data = array(
            'text' => $codesend_off,
            'chat_id' => $chat_id,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
        break;


        case '/opensectors':
        case '/opensectors@'.NAME_BOT:
        $sectorsOpenCount = sectorsOpenCount($jsonObj);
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