<?php

function userRequestCommand($text, $chatId, int $revision = 0)
{

    global $newUser, $exitUser, $jsonObj, $replyToMessageId;
    $cipher = array();
    $cipher[] = 'http://fotohost.by/images/2017/07/27/morze_code.jpg';
    $cipher[] = 'http://fotohost.by/images/2017/07/27/braille.jpg';
    $cipher[] = 'http://fotohost.by/images/2017/07/27/tableMendeleev.jpg';

    $data = array();
    $data['chat_id'] = $chatId;
    $data['parse_mode'] = 'HTML';


    switch ($text) {

        case '/start': // Запуск бота (в разработке) работате по умолчанию
            $data['text'] = 'Бот может быть включен только администратором!';
            requestToTelegram($data);
            break;

        case '/info': // Информация по игре
            $data = array(
                'chat_id' => $chatId,
                'message_thread_id' => 215, // Параметр для отдельной ветки чата
                'text' => 'Информация по игре отсутствует',
            );
            requestToTelegram($data);
            break;

        case '/help': // Помощь
            $data['text'] = "<b>Доступные команды:</b>
    /start - запуск бота /Отключено/
    /info - информация по игре /Отключено/
    /help - справка
    /gdoc - гуглдок /Отключено/
    /abc - алфавит с нумерацией /перевод в алфавит/
    /morse - азбука Мозре
    /braille - азбука Брайля
    /mendeleev - таблица Менделеева
    /codesendOn - отправка кодов в основное поле
    /codesendBonus - отправка кодов в бонусное поле
    /codesendOff - выключить отправку кодов из чата

    Шифр Бодо: /bodo .o ..o .. ooo .o ooo .. ooo
    Шифр Цезаря: /cesar abc или /cesar абв
    Коорды по адресу: /loc Город Улица № дома
    Алфавитный конвертер: /alf 10 или /alf абв или /alf abc
    Анаграмматор: /anag апельсин
    Конвертер цифр в элементы: /elem 27 20 49

    /openSectors - незакрытые сектора
    /chatid - ID чата
    /avatar - авы для поля";
            requestToTelegram($data);
            break;

        case '': // Приветствие при добавлении пользователя
            if ($exitUser != null) {
                require __DIR__ . '/../arrays/answersBot.php';
                $randNum = mt_rand(0, $quoteExitCount);
                $data['text'] = $quoteExit[$randNum];
                $data['reply_to_message_id'] = $replyToMessageId;

                requestToTelegram($data);
            } elseif ($newUser != null) {
                require __DIR__ . '/../arrays/answersBot.php';
                $randNum = mt_rand(0, $quoteCount);

                if ($newUser == "WilSoN684") {
                    $randNum = 5;
                }

                $data['text'] = $quote[$randNum];
                $data['reply_to_message_id'] = $replyToMessageId;
                requestToTelegram($data);
            } elseif ($newUser or $exitUser == null) {

            }
            break;

        case '/chatid': // Возвтращение ID чата
            $data['text'] = $chatId;
            requestToTelegram($data);
            break;

        case '/abc':
            $data['text'] = '<pre>
А - 1   Й - 11   У - 21   Э - 31
Б - 2   К - 12   Ф - 22   Ю - 32
В - 3   Л - 13   Х - 23   Я - 33
Г - 4   М - 14   Ц - 24
Д - 5   Н - 15   Ч - 25
Е - 6   О - 16   Ш - 26
Ё - 7   П - 17   Щ - 27
Ж - 8   Р - 18   Ъ - 28
З - 9   С - 19   Ы - 29
И - 10  Т - 20   Ь - 30

A - 1   K - 11   U - 21
B - 2   L - 12   V - 22
C - 3   M - 13   W - 23
D - 4   N - 14   X - 24
E - 5   O - 15   Y - 25
F - 6   P - 16   Z - 26
G - 7   Q - 17
H - 8   R - 18
I - 9   S - 19
J - 10  T - 20
</pre>';
            requestToTelegram($data);
            break;

        case '/morse':
            $data['photo'] = $cipher[0];
            requestToTelegram($data, 'sendPhoto');
            break;

        case '/braille':
            $data['photo'] = $cipher[1];
            requestToTelegram($data, 'sendPhoto');
            break;

        case '/mendeleev':
            $data['photo'] = $cipher[2];
            requestToTelegram($data, 'sendPhoto');
            break;

        case '/gdoc':
            $data['text'] = 'Гуглдок отсутствует';
            requestToTelegram($data);
            break;

        case '/avatar':
            $avatarAvatar = array(
                'Драйвер [1]' => 'http://fotohost.by/images/2017/06/10/1010e8.jpg',
                'Штурман [2]' => 'http://fotohost.by/images/2017/06/10/2.2.jpg',
                '- [3]' => 'http://fotohost.by/images/2017/06/10/3.2.jpg',
                '- [4]' => 'http://fotohost.by/images/2017/06/10/4.2.jpg',
                '- [5]' => 'http://fotohost.by/images/2017/06/10/5.2.jpg',
            );

            foreach ($avatarAvatar as $key => $value) {
                $data = array(
                    'chat_id' => $chatId,
                    'photo' => $value,
                    'caption' => $key,
                );
                requestToTelegram($data, 'sendPhoto');
            }
            break;

        case '/codesendon':
        case '/codesendbonus':
        case '/codesendoff':
            $mode = substr($text, strlen('/codesend'));
            $data['text'] = etbSetCodeMode($revision, $mode) ? match ($mode) {
                'on' => '⚠️ <b>ВКЛЮЧЕНА</b> отправка в <b>ОСНОВНОЕ</b> поле!',
                'bonus' => '✳️ <b>ВКЛЮЧЕНА</b> отправка в <b>БОНУСНОЕ</b> поле!',
                'off' => '❌ Отправка кодов из чата <b>ВЫКЛЮЧЕНА</b>!',
            } : 'Не удалось сохранить режим. Проверьте SQLite и настройки игры.';
            requestToTelegram($data);
            break;

        case '/opensectors':
            $data['text'] = sectorsOpenCount($jsonObj);
            requestToTelegram($data);
            break;

        case '/покажи сиськи':
            $data['photo'] = "http://memesmix.net/media/created/jm4thw.jpg";
            requestToTelegram($data, 'sendPhoto');
            break;
    }
}
