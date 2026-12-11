<?php
    set_time_limit(0);
    $start = microtime(1);

    ///////////////////////////////////////////////////////////////////////////
    // Подключаем функции, классы и файлы с настройками
    include_once realpath(__DIR__ . '/autorise.php');
    include_once realpath(__DIR__ . '/../config/telegramConfig.php');
    include_once realpath(__DIR__ . '/../config/brauserConfig.php');

    include_once realpath(__DIR__ . '/../function/functionParser.php');
    include_once realpath(__DIR__ . '/../function/requestToTelegram.php');
    include_once realpath(__DIR__ . '/../function/sectorsCount.php');
    include_once realpath(__DIR__ . '/../function/statusGame.php');

    if (! function_exists('autoloder')) {
        function autoloder($class)
        {
            $file = realpath(__DIR__ . "/../classes/{$class}.class.php");
            if (file_exists($file)) {require_once $file;}
        }
    }

    spl_autoload_register('autoloder'); // Загружаем автолодер для классов

    $fileData           = realpath(__DIR__ . '/../files/data.txt');
    $linkFileHelp       = realpath(__DIR__ . '/../files/hints.txt');
    $linkFileLevel      = realpath(__DIR__ . '/../files/level.txt');
    $urlStatusGameEvent = realpath(__DIR__ . '/../files/statusGameEvent.txt'); // Логирование статуса игры
    $linkFileMessageId  = realpath(__DIR__ . '/../files/messageId.txt');

    // Подключаем функции, классы и файлы с настройками
    ///////////////////////////////////////////////////////////////////////////

    ///////////////////////////////////////////////////////////////////////////
    // Создаем управляющий класс

    $jsonObj = new jsonParser($fileData); // Создаем новый экземпляр класса
    $jsonObj->jsonDecode();               // Вызываем метод парсинга Json движка

    $levelName      = $jsonObj->LevelName;          // Имя уровня
    $levelNumber    = $jsonObj->LevelNumber;        // Номер уровня
    $event          = $jsonObj->Event;              // Состояние движка
    $chatId         = $jsonObj->fileDataArray[4];   // ID чата для отправки задайний и пр. данных
    $numberGame     = $jsonObj->fileDataArray[7];   // Номер игры для логирования
    $hasAnswerBlock = $jsonObj->hasAnswerBlockRule; // Проверка движка на блокировку ответов
    $taskNoFormat   = $jsonObj->task;               // Неотформатированный текст задания

    //echo $taskNoFormat;
    // Создаем управляющий класс
    ///////////////////////////////////////////////////////////////////////////

    ///////////////////////////////////////////////////////////////////////////
    // Автопереход

    $levelNumberName = $levelNumber . ".  " . $levelName; // Имя и номер уровня

    $timeout = $jsonObj->timeout; // Время до автоперехода
    if ($timeout == 0) {
        $timeoutSend = 'Нет автоперехода';
    } else {
        $timeoutMin = $timeout / 60; // Время до автоперехода
        if ($timeoutMin > 60) {
            $h           = gmdate("H", $timeout);
            $m           = gmdate("i", $timeout);
            $timeoutH    = "$h час. $m мин.";
            $timeoutSend = "⏱ Автопереход через " . $timeoutH;
        } else {
            $timeoutSend = "⏱ Автопереход через " . $timeoutMin . " мин.";
        }
    }

    // Автопереход
    ///////////////////////////////////////////////////////////////////////////

    ///////////////////////////////////////////////////////////////////////////
    // Сообщение автора

    $readFileMessageId = new fReadFile($linkFileMessageId); // Создаем новый обьект
    $readFileMessageId->read();                             // Вызываем метод считывания файла
    $messageIdFile = $readFileMessageId->fReadResult;       // Получаем содержимое файла (id сообщение автора)

    $jsonObj->messagesAdmin();            // Инициализируем новый метод получения сообщения автора
    $messageId   = $jsonObj->messageId;   // ID сообщения в системе
    $messageText = $jsonObj->messageText; // Текст сообщения автора
    $ownerLogin  = $jsonObj->ownerLogin;  // Логин автора сообщения

    if ($messageId !== null and $messageId > $messageIdFile) {
        $fileWrite = new fWriteDb($linkFileMessageId);
        $fileWrite->write($messageId); // Перезапись ID сообщения автора

        $messagesAdmin = "💬️ <b>Сообщение автора</b>\n<b>" . $ownerLogin . ":</b> " . $messageText;
        sendInChat($chatId, $messagesAdmin);
        exit();
    }

    // Сообщение автора
    ///////////////////////////////////////////////////////////////////////////

    ///////////////////////////////////////////////////////////////////////////
    // Получаем кол-во секторов

    if ($jsonObj->json->Level != null) {
        $sectorsCount = sectorsCount($jsonObj->json); // Получаем кол-во секторов
    }

    // Получаем кол-во секторов
    ///////////////////////////////////////////////////////////////////////////

    ///////////////////////////////////////////////////////////////////////////
    // Читаем файлы

    $readFileLevel = new fReadFile($linkFileLevel); // Создаем новый обьект
    $readFileLevel->read();                         // Вызываем метод считывания файла с номером уровня

    // Читаем файлы
    ///////////////////////////////////////////////////////////////////////////

    ///////////////////////////////////////////////////////////////////////////
    // Проверка состояния игры и выполнения заданых функций

    if ($event > 0) {
        if ($event == 6 or 17) {
            $statusGameEvent = new fReadFile($urlStatusGameEvent);
            $statusGameEvent->read();

            if ($statusGameEvent->fReadResult == 0) {
                $endGame = "GAME END";
                sendInChat($chatId, $endGame);
            }
            $statusGameEvent = new fWriteDb($urlStatusGameEvent);
            $statusGameEvent->write($event); // Запись статуса в файл
        }

        $event = statusGame($event); // Состояние игры с текстовой расшифровкой

    } else {

        if ($event == 0) {
            $statusGameEvent = new fReadFile($urlStatusGameEvent);
            $statusGameEvent->read();

            if ($statusGameEvent->fReadResult == 6) {
                $endStart = "GAME START";
                sendInChat($chatId, $endStart);

                $statusGameEvent = new fWriteDb($urlStatusGameEvent);
                $statusGameEvent->write($event); // Запись статуса в файл
            }

            $event = 'Игра в активном состоянии';
        }

        if (! empty($levelNumber)) {

            $issueLogFileUrl   = __DIR__ . '/../files/issueLevels.txt'; // Логирование выдачи заданий по уровням
            $writeiIssueLevels = new writeLogFile($issueLogFileUrl);

            if ($levelNumber != $readFileLevel->fReadResult) // Лог изменения номера уровня!
            {
                $writeiIssueLevels->write("Выдача задания: уровень $levelNumber"); // Запись текста задания в лог

                ///////////////////////////////////////////////////////////////////////////
                // Перезапись номера уровня в БД

                $fileWriteLevel = new fWriteDb($linkFileLevel);
                $fileWriteLevel->write($levelNumber); // Перезапись номера уровня в БД

                // Перезапись номера уровня в БД
                ///////////////////////////////////////////////////////////////////////////

                ///////////////////////////////////////////////////////////////////////////
                // Получение задания / очистка от тегов / поиск картинок

                $jsonObj->formatText($taskNoFormat);      // Инициализируем новый метод получения сообщения автора
                $task          = $jsonObj->formatText;    // Отформатированное задание
                $urlImage      = $jsonObj->urlImage;      // Массив ссылок на картинки
                $countURLimage = $jsonObj->countURLimage; // Кол-во картинок
                $coordinates   = $jsonObj->coordinates;   // Получение координат из задания

                // Получение задания / очистка от тегов / поиск картинок
                ///////////////////////////////////////////////////////////////////////////

                ///////////////////////////////////////////////////////////////////////////
                // Отправка номера уровня с проверкой на блокировку кодов

                if ($hasAnswerBlock == true) {
                    $AnswerBlock = "🔒 <b>Внимание!</b> На уровне ограничение ввода кодов!";
                    $levelText   = "❗️ #АП $levelNumberName \n<b>$sectorsCount</b> \n$timeoutSend \n$AnswerBlock";
                    // Отправка Апа и Кол-ва уровней
                } else {
                    $levelText = "❗️ #АП $levelNumberName \n<b>$sectorsCount</b> \n$timeoutSend";
                    // Отправка Апа и Кол-ва уровней
                }
                sendInChat($chatId, $levelText);

                // Отправка номера уровня с проверкой на блокировку кодов
                ///////////////////////////////////////////////////////////////////////////

                ///////////////////////////////////////////////////////////////////////////
                // Отправка заданий в чат

                $textTask = "📜 <b>Задание:</b> \n $task"; // Отправка задания в чат
                sendInChat($chatId, $textTask);

                $taskLogFileUrl = __DIR__ . "/../files/logFiles/taskLog/game_$numberGame.txt";
                $writeTask      = new writeLogFile($taskLogFileUrl);
                $writeTask->write("Уровень $levelNumber \n 📜 Задание: \n $task"); // Запись текста задания в лог

                // Отправка заданий в чат
                ///////////////////////////////////////////////////////////////////////////

                ///////////////////////////////////////////////////////////////////////////
                // Отправка каритнок в чат

                if ($countURLimage > 1) // Проверка кол-ва картинок
                {
                    $i = 0;
                    foreach ($urlImage[1] as $imageUrl) // Выбор ссылок на картинки из массива
                    {
                        sendPhotoInChat($chatId, $imageUrl);
                        $i++;
                        if ($i == 5) {
                            break;
                        }
                        // Отправка N картинок в чат (установить нужное значение)
                    }
                }

                // Отправка каритнок в чат
                ///////////////////////////////////////////////////////////////////////////

                ///////////////////////////////////////////////////////////////////////////
                // Отправка координат

                if ($coordinates[0]) {
                    sendInChatCoordinates($chatId, $coordinates); // Отправка координат в чат (точка на карте)
                    sendInChatMarkDown($chatId, $coordinates[0]); // Отправка координат в чат
                }

                // Отправка координат
                ///////////////////////////////////////////////////////////////////////////

                ///////////////////////////////////////////////////////////////////////////
                // Перезапись статуса подсказок после получения нового задания

                $fileWrite = new fWriteDb($linkFileHelp);
                $fileWrite->write('0'); // Перезапись статуса подсказок после получения нового задания
                exit();

                // Перезапись статуса подсказок после получения нового задания
                ///////////////////////////////////////////////////////////////////////////

            }

        } else {
            /* $writeiIssueLevels->write("Ложное срабатывание не пройдет: уровень $levelNumber");*/
            // Логирование выдачи заданий, ложныех срабатываний и текста заадний
        }

        $jsonObj->jsonHelps($linkFileHelp, $chatId); // Проверка подсказок
    }

    // Проверка состояния игры и выполнения заданых функций
    ///////////////////////////////////////////////////////////////////////////

    ///////////////////////////////////////////////////////////////////////////
    // Логирование
    $timeLog = microtime(1) - $start;

    $myFile   = __DIR__ . "/../files/logFiles/gamesLog/logGames_$numberGame.txt";
    $writeLog = new writeLogFile($myFile);
    $writeLog->write($timeLog); // Перезапись статуса подсказок после получения нового задания

    // Логирование
    ///////////////////////////////////////////////////////////////////////////

?>

<div class="row content-parser">
    <div class="col-2">
        Уровень движка:
    </div>
    <div class="col-1">
        <?php echo $levelNumber; ?>
    </div>
    <div class="col-2">
        Статус игры:
    </div>
    <div class="col-7">
        <div id="ajax"></div>
        <?php echo '<div class="event">' . $event . '</div>'; ?>
    </div>
</div>

<div class="row content-level">
    <div class="col-3">
        Текущий:
    </div>
    <div class="col-5">
        <?php echo $levelNumberName; ?>

    </div>
</div>

<div class="row content-timeout">
    <div class="col-3">
        Автопереход через:
    </div>
    <div class="col-5">
        <?php echo $timeoutSend; ?>
    </div>
</div>

<div class="row content-sectors">
    <div class="col-3">
        Кол-во секторов:
    </div>
    <div class="col-5">
        <?php echo $sectorsCount; ?>
    </div>
</div>

<div class="row content-time">
    <div class="col-5">
        <?php echo 'Сейчас: ' . date('Y-m-d H:i:s A') . "\n"; ?>
    </div>
</div>