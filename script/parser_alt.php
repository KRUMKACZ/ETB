<?php
        set_time_limit(0);
        
        $start = microtime(1);
        // Получаем обработчик с функциями  // Установка токена
        include_once('../config/telegram_config.php');
        include_once('../function/functionParser.php');
        include_once ('simple_html_dom.php');
        include_once ('autorise_parser.php');

        $linkGame = '../files/data.txt';

        $arrayFileData = file($linkGame, FILE_IGNORE_NEW_LINES); // Чтение из файла
        $html = curl_get($arrayFileData[2]);
        $dom = str_get_html($html);

        //-------------------- СОДЕРЖИМОЕ СТРАНИЦЫ --------------------//
        $content = $dom->find('.content');
        $content_levelid = $dom->find('.aside');
        $code_valide = $dom->find('.pane');
        //-------------------- СОДЕРЖИМОЕ СТРАНИЦЫ --------------------//



        foreach ($content as $sectorsEn) // Кол-во секторов (цифра)
        {
            $timer = $sectorsEn->find('strong', 0)->plaintext;
            $h3one = $sectorsEn->find('h3', 0)->plaintext;
            $h3two = $sectorsEn->find('h3', 1)->plaintext;
            $h3three = $sectorsEn->find('h3', 2)->plaintext;

            if ($h3one == 'Задание') 
            { 
                $numSectors = 0;
                $h3hint = 1;
            } 

            if ($timer == 'Автопереход' and $h3two == 'Задание') 
            { 
               $numSectors = 0;
               $h3hint = 2;
            } 

            if ($h3three == 'Задание') 
            { 
                $numSectors = $sectorsEn->find('h3', 1)->plaintext;
                $numSectors = substr($numSectors, 9, 28);
                $numSectors = preg_replace("/[^0-9]/", '', $numSectors);
                $numSectorsText = 1;
                $h3hint = 3;
                echo  $numSectors;
            } 

            if (!isset($timer) and $h3two == 'Задание') 
            { 
                $numSectors = $sectorsEn->find('h3', 0)->plaintext;
                $numSectors = trim($numSectors);
                $numSectors = substr($numSectors, 0, -36);
                $numSectors = preg_replace("/[^0-9]/", '', $numSectors);
                $numSectorsText = 0;
                $h3hint = 3;
            } 
        } 


        foreach ($content as $taskFiltr) // Кол-во секторов (цифра)
        {
            $taskImage = $taskFiltr->find('p', $numSectors)->innertext; // Задание с изображениями
            $task = $taskFiltr->find('p', $numSectors)->plaintext; // Задание без тегов
        } 

        preg_match_all('#<img.*src="(.*)".*>#isU', $taskImage, $match);

        //Проверка и получение только ссылки
        if (strlen($imgosn)<1)
        {
            preg_match_all('#<img.*src="(.*)".*>#isU', $taskImage, $match); 
            $imgosn = $match[1][0]; // Изображение задания
        } 
        $imgosn = trim($imgosn);

        // echo  $imgosn;
        /*echo "<pre>" ;
        print_r($match);
        echo "<pre>" ;*/


        foreach ($content as $levels) // Уровень движака
        {
            $level = $levels->find('span', 0);
            $level = strip_tags($level);
        }

        if (strpos($level, 'Игра начнется') !== false) // именно через жесткое сравнение
        {
            $level = 0;
            $task = "Игра еще не началась!";
        }

        foreach ($content as $levels_en) // Уровень * из * - Название уровня.
        {
            $level_en_as = $levels_en->find('h2', 0)->plaintext;
        } 

        foreach ($content as $sectors_en) // Кол-во секторов
        {
            $numSectorsText = $sectors_en->find('h3', $numSectorsText)->plaintext;
            $numSectorsText = trim($numSectorsText);
            if ($numSectorsText) 
            {
                $numSectorsText = $numSectorsText;
            }
        } 

        foreach ($content as $sectors_en) {
            $sectorFinish = $sectors_en->find('span.color_sec', 0)->plaintext;
    } // Кол-во секторов

    echo "<br/> $sectorFinish";

    
        //-------------------- СОДЕРЖИМОЕ СТРАНИЦЫ --------------------//
        foreach ($code_valide as $code_en) 
        {
            $code_val = $code_en->find('ul.history span.color_correct', 0)->plaintext;
            $code_val_bon = $code_en->find('ul.history li.correct span.color_bonus', 0)->plaintext;
        }

        //-------------------- СОДЕРЖИМОЕ СТРАНИЦЫ --------------------//
        $cont_levelid = implode(" ", $content_levelid);
        preg_match('|name="LevelId"\svalue="(\d+)"|', $cont_levelid, $levelid_1);
        $levelid = strip_tags($levelid_1[1]);

        $levelid_file = '../files/levelid.txt';
        $rli = fopen($levelid_file, "r+");
        $levelid_db = fgets($rli);
        fclose($rli);

        if ($levelid !== $levelid_db) 
        {
            $level_file = $levelid;
            $fh_level = fopen($levelid_file, "w+");
            $success = fwrite($fh_level, $level_file);
            fclose($fh_level);
        }

        /*  --  --  */

        /*  --  ХИНТЫ  --  */
        foreach ($content as $hint) {
            $hintOne = $hint->find('h3', $h3hint)->plaintext;
            $bonusOne = substr($hintOne, 0, 18);
        }

        echo $bonusOne;
        
        if ($bonusOne == "Бонус 1" or !$bonusOne) {
            echo "Подсказок нет!";
        } 

        if ($bonusOne == "Подсказка" ) {
            $hintOne = $hint->find('h3', $h3hint)->next_sibling()->plaintext;
            $hintOne = strip_tags($hintOne);
        } elseif (!$hintOne) {
            echo "Переменная подсказки не существует!";
        }

        


        /*  --  ХИНТЫ  --  */





        $db = '../files/level.txt';

        $r = fopen($db, 'r+');
        $level_db=fread($r,filesize($db));
        fclose($r);



        if ($level > $level_db) // Отправка сообщения в чат
        {
            $data = $level; 
            $fh = fopen($db, "w+");
            $success = fwrite($fh, $data);
            fclose($fh);


            $chatId = $arrayFileData[4];
            $levelText = "❗️ #АП $level_en_as (<b>$numSectorsText</b>)"; // Отправка Апа и Кол-ва уровней
            sendLevelInChat($text, $chatId, $levelText);

            $textTask = "<b>Задание:</b> $task"; // Отправка задания в чат
            sendTaskInChat($text, $chatId, $textTask);

            if (!empty($imgosn)) // Отправка картинки в чат
            {
                foreach ($match[1] as $imgosn) {
                sendPhotoInChat($text, $chatId, $imgosn);  
                }
            } 

            exit();
        }  

        $dom->clear();
        unset($dom);
        
        echo '</br>';
        echo microtime(1) - $start;
?>