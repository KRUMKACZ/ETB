<?php
set_time_limit(0);
$start = microtime(1);
        // Получаем обработчик с функциями  // Установка токена
        include_once('../config/telegramConfig.php');
        include_once('../function/functionParser.php');
        include_once('../function/requestToTelegram.php');
        include_once('../function/requestToTelegramSendPhoto.php');
        include_once('../function/sendHintInChat.php');
        include_once('../function/sectorsCount.php');
        include_once('../function/statusGame.php');
       // include_once('../function/sectorsOpenCount.php');
        include_once('autorise_parser.php');

        $fileData = '../files/data.txt';

        $arrayFileData = file($fileData, FILE_IGNORE_NEW_LINES); // Чтение из файла
        $json = curl_get($arrayFileData[2]); // Получение json обьекта 
        $json = json_decode($json);
        $LevelName = $json->Level->Name; //Декодирование json обьекта
        $LevelNumber = $json->Level->Number; // Номер уровня
        $LevelId = $json->Level->LevelId; // ID формы ввода кода
        $Event = $json->Event; // Состояние движка

        $LevelNumberName = $LevelNumber." ".$LevelName; 

        $timeout = $json->Level->Timeout; // Автоперехад
        $timeout = $timeout/60;
        $timeoutSend = "Автопереход через ".$timeout." минут";
        if ($timeout == 0) {
            $timeoutSend = 'Нет автоперехода';
        }

        $sectorsCount = sectorsCount($json); // Получаем кол-во секторов
       // $sectorsOpenCount = sectorsOpenCount($json); // Получаем кол-во открытых секторов
        

        $task = $json->Level->Tasks[0]->TaskTextFormatted; // Задание

        $imageTask = $task; // объявляем массив
        $filtrImage = '#<img.*?src=["\']*([\S]+)["\'].*?>#si';
        preg_match_all($filtrImage, $imageTask, $urlimage); // Парсим ссылку на картинку
        $countURLimage = count($urlimage[1]);

        $task = preg_replace("|<img[\s\S]+>|iU", " <i>img</i> ", $task); // Обрезка тега
        $task = strip_tags($task, '<br><b>');
        $task = str_replace("<br/>", "\n", $task);
        $task = $task . "\n" . $urlimage[1][0];

        $db = '../files/level.txt';
        $r = fopen($db, 'r+');
        $level_db=fread($r,filesize($db));
        fclose($r);


        if ($Event > 0) // Состояние игры
        {
           $Event = statusGame($Event);

       } else {
           $Event = 'Игра в активном состоянии';

        if ($LevelNumber > $level_db) // Отправка сообщения в чат (оптимизировано для нелинейной последовательности)
        {
            $data = $LevelNumber; // Перезапись номера уровня в БД
            $fh = fopen($db, "w+");
            $success = fwrite($fh, $data);
            fclose($fh);

            $chatId = $arrayFileData[4];
            $levelText = "❗️ #АП $LevelNumberName \n<b>$sectorsCount</b> \n$timeoutSend"; // Отправка Апа и Кол-ва уровней
            sendLevelInChat($text, $chatId, $levelText);

            $textTask = "📜 <b>Задание:</b> \n $task"; // Отправка задания в чат
            sendTaskInChat($text, $chatId, $textTask);

            if ($countURLimage > 1) // Отправка картинок в чат
            {
                foreach ($urlimage[1] as $imageUrl) {
                    sendPhotoInChat($chatId, $imageUrl);
                }
            }

            $searchCoordinates = "/([0-9]{2,3}\.[0-9]{4,6})(\S?)(\s{1,3})([0-9]{2,3}\.[0-9]{4,6})/";
            preg_match($searchCoordinates, $task, $coordinates);
            if (!$coordinates[0]) {
               echo "Координаты не найдены!";
           } else {
            sendTaskInChat($text, $chatId, $coordinates[0]);
            }

            $hints = '../files/hints.txt'; // Перезапись статуса подсказок после получения нового задания
            $data = 0; 
            $fh = fopen($hints, "w+");
            $success = fwrite($fh, $data);
            fclose($fh);
            exit();
        }

        $hintNumberOne = $json->Level->Helps[0]->Number; // Подсказка 1
        $hintNumberTwo = $json->Level->Helps[1]->Number; // Подсказка 2
        $hintNumberThree = $json->Level->Helps[2]->Number; // Подсказка 3
        $hintNumberFor = $json->Level->Helps[3]->Number; // Подсказка 4
        $hintNumberFive = $json->Level->Helps[4]->Number; // Подсказка 5


        $hintOne = $json->Level->Helps[0]->HelpText; // Подсказка 1
        $hintTwo = $json->Level->Helps[1]->HelpText; // Подсказка 2
        $hintThree = $json->Level->Helps[2]->HelpText; // Подсказка 3
        $hintFor = $json->Level->Helps[3]->HelpText; // Подсказка 4
        $hintFive = $json->Level->Helps[4]->HelpText; // Подсказка 5


        $hints = '../files/hints.txt';
        $r = fopen($hints, 'r+');
        $hintsDb=fread($r,filesize($hints));
        fclose($r);


        if ($hintOne == false) {
            $hintOne = 'Подсказки еще нет';
        } elseif ($hintOne == true and $hintNumberOne > $hintsDb) {
            $data = $hintNumberOne; 
            $fh = fopen($hints, "w+");
            $success = fwrite($fh, $data);
            fclose($fh);

            $chatId = $arrayFileData[4];
            $levelText = "🚑 <b>#Подсказка 1 </b>
$hintOne";
sendHintInChat($chatId, $levelText);
exit();
}


if ($hintTwo == false) {
    $hintTwo = 'Подсказки еще нет';
} elseif ($hintTwo == true and $hintNumberTwo > $hintsDb) {
    $data = $hintNumberTwo; 
    $fh = fopen($hints, "w+");
    $success = fwrite($fh, $data);
    fclose($fh);

    $chatId = $arrayFileData[4];
    $levelText = "🚑 <b>#Подсказка 2 </b>
$hintTwo";
sendHintInChat($chatId, $levelText);
exit();
}


if ($hintThree == false) {
    $hintThree = 'Подсказки еще нет';
} elseif ($hintThree == true and $hintNumberThree > $hintsDb) {
    $data = $hintNumberThree; 
    $fh = fopen($hints, "w+");
    $success = fwrite($fh, $data);
    fclose($fh);

    $chatId = $arrayFileData[4];
    $levelText = "🚑 <b>#Подсказка 3 </b>
$hintThree";
sendHintInChat($chatId, $levelText);
exit();
}


if ($hintFor == false) {
    $hintFor = 'Подсказки еще нет';
} elseif ($hintFor == true and $hintNumberFor > $hintsDb) {
    $data = $hintNumberFor; 
    $fh = fopen($hints, "w+");
    $success = fwrite($fh, $data);
    fclose($fh);

    $chatId = $arrayFileData[4];
    $levelText = "🚑 <b>#Подсказка 4 </b>
$hintFor";
sendHintInChat($chatId, $levelText);
exit();
}


if ($hintFive == false) {
    $hintFive = 'Подсказки еще нет';
} elseif ($hintFive == true and $hintNumberFive > $hintsDb) {
    $data = $hintNumberFive; 
    $fh = fopen($hints, "w+");
    $success = fwrite($fh, $data);
    fclose($fh);

    $chatId = $arrayFileData[4];
    $levelText = "🚑 <b>#Подсказка 5 </b>
$hintFive";
sendHintInChat($chatId, $levelText);
exit();
}


}


        echo microtime(1) - $start;


?>