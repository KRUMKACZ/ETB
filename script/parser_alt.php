
<script type='text/javascript'>
    function obnovit_stranicu() {
        location.reload();
    }
    setInterval("obnovit_stranicu()", 1000);
</script>

<?php

include_once('../script/simple_html_dom.php');
include_once('../script/autorise.php');

$link_game = '../files/data.txt';

$array = file($link_game, FILE_IGNORE_NEW_LINES);
// Чтение из файла
$html = curl_get($array[2]);
$dom = str_get_html($html);

//-------------------- СОДЕРЖИМОЕ СТРАНИЦЫ --------------------//
$content = $dom->find('.content');
$content_levelid = $dom->find('.aside');
$code_valide = $dom->find('.pane');
//-------------------- СОДЕРЖИМОЕ СТРАНИЦЫ --------------------//

foreach ($content as $levels){
    $level = $levels->find('span', 0);
    $level = strip_tags($level);
} // Уровень движака

foreach ($content as $levels_en) {
    $level_en_as = $levels_en->find('h2', 0)->plaintext;
} // Уровень * из * - Название уровня.

foreach ($content as $sectors_en) {
    $sector_en_as = $sectors_en->find('h3', 1)->plaintext;
} // Кол-во секторов

//////////////////////////////////////////////////////////////////////////////////////////
foreach ($code_valide as $code_en) {
    $code_val = $code_en->find('ul.history span.color_correct', 0);
    $code_val_bonus = $code_en->find('ul.history li.correct span.color_bonus', 0);
}

//////////////////////////////////////////////////////////////////////////////////////////

//////////////////////////////////////////////////////////////////////////////////////////
$cont = implode(" ", $content);
preg_match("|Подсказка|", $cont, $hint_en);
preg_match("|Бонус|", $cont, $bonus_en);
preg_match("|Штрафная подсказка|", $cont, $hint_en_straf);
$hint_en_t = strip_tags($hint_en[0]); // Проверка на подсказки
$bonus_en = strip_tags($bonus[0]); // Проверка на бонусы
$hint_en_t_straf = strip_tags($hint_en_straf[0]); // Проверка на подсказки

//////////////////////////////////////////////////////////////////////////////////////////
$cont_levelid = implode(" ", $content_levelid);
preg_match('|name="LevelId"\svalue="(\d+)"|', $cont_levelid, $levelid_1);
$levelid = strip_tags($levelid_1[1]); 

if ($levelid !== $levelid_db) {

    $levelid_file = '../files/levelid.txt';

    $rli = fopen($levelid_file, 'r+');
    $levelid_db=fread($rli,filesize($levelid_file));
    fclose($rli);

    $level_file = $levelid;
    $fh_level = fopen($levelid_file, "r+");
    $success = fwrite($fh_level, $level_file);

}

//////////////////////////////////////////////////////////////////////////////////////////

if ($hint_en_t == "Подсказка"){
    $filter_1 = "|(?<=Задание)[\w\W]*?(?=Подсказка)|";
    preg_match($filter_1, $cont, $task_en_1);
    $task_en_t_1 = strip_tags($task_en_1[0]);  // Текст задания когда есть подсказка
}
elseif ($bonus_en == "Бонус"){
    $filter_1 = "|(?<=Задание)[\w\W]*?(?=Бонус)|";
    preg_match($filter_1, $cont, $task_en_1);
    $bonus_en_1 = strip_tags($task_en_1[0]);  // Текст задания когда есть подсказка
} 

elseif ($hint_en_t_straf == "Штрафная подсказка"){
    $filter_1 = "|(?<=Задание)[\w\W]*?(?=Штрафная подсказка)|";
    preg_match($filter_1, $cont, $task_en_1);
    $hint_en_t_straf_1 = strip_tags($task_en_1[0]);  // Текст задания когда есть подсказка
} 

else {
    $filter = "|(?<=Задание)[\w\W]*|";
    preg_match($filter, $cont, $task_en);
    $task_en_t = strip_tags($task_en[0]); // Текст задания когда нет подсказки
}

$image_task = $cont; // объявляем массив
$filtr_image = '#<img.*?src=["\']*([\S]+)["\'].*?>#si';
preg_match_all($filtr_image, $image_task, $image); // Парсим ссылку на картинку
foreach($image[1] as $image_t) {

}

$task_result = $task_en_t.$bonus_en_1.$task_en_t_1.$hint_en_t_straf_1.$image_t;

$task_result = trim($task_result);

//////////////////////////////////////////////////////////////////////////////////////////


//////////////////////////////////////////////////////////////////////////////////////////
/*
$cont = implode(" ", $content);
$hint_1_filter = "|(?<=Подсказка)[\w\W]*?(?=Подсказка)|";
preg_match($hint_1_filter, $cont, $hint_1);

$hint_12_filter = "|(?<=Подсказка)[\w\W]*?(?=Бонус)|";
preg_match($hint_12_filter, $cont, $hint_12);

$hint_11_filter = "|(?<=Подсказка)[\w\W]*|";
preg_match($hint_11_filter, $cont, $hint_11);

$hint_1_final = $hint_1[0].$hint_11[0].$hint_12[0];
$hint_1_final = strip_tags($hint_1_final);
echo "Подсказка 1: $hint_1_final";  // Текст хинта
echo '</br>';

$cont = implode(" ", $content);
$hint_2_filter = "|(?<=Подсказка\ 2)[\w\W]*?(?=Подсказка)|";
preg_match($hint_2_filter, $cont, $hint_2);

$hint_22_filter = "|(?<=Подсказка\ 2)[\w\W]*|";
preg_match($hint_22_filter, $cont, $hint_22);

$hint_2_final = $hint_2[0].$hint_22[0];
$hint_2_final = strip_tags($hint_2_final);
echo "Подсказка 2: $hint_2_final";  // Текст хинта
echo '</br>';

$cont = implode(" ", $content);
$hint_3_filter = "|(?<=Подсказка\ 3)[\w\W]*|";
preg_match($hint_3_filter, $cont, $hint_3);
$hint_3_final = $hint_3[0];
$hint_3_final = strip_tags($hint_3_final);
echo "Подсказка 3: $hint_3_final";  // Текст хинта
//////////////////////////////////////////////////////////////////////////////////////////


if (!empty($hint_1_final)) {

    $botToken = "337974287:AAH_v-_BRQ3xUZE9jQU53qeWFed6DjhRlYE";
    $website = "https://api.telegram.org/bot".$botToken;
    $chatid = $array[4];

    $hint = "❗️ <b>Подсказка 1</b> $level_en_as";
    file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$hint);

    $text = $hint_1_final;
    file_get_contents($website."/sendmessage?chat_id=".$chatid."&text=".$text);

}

*/

echo '</br>';

//////////////////////////////////////////////////////////////////////////////////////////

// Открываем файл
$db = '../files/level.txt';

$r = fopen($db, 'r+');
$level_db=fread($r,filesize($db));
fclose($r);
// Чтение из файла

if ($level > $level_db) {

    $botToken = "337974287:AAH_v-_BRQ3xUZE9jQU53qeWFed6DjhRlYE";
    $website = "https://api.telegram.org/bot".$botToken;
    $chatid = $array[4];

    $lvl = "❗️ %23АП $level_en_as";
    file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$lvl);
    $text_zadanie = "<b>Задание:</b> $task_result";
    file_get_contents($website."/sendmessage?chat_id=".$chatid."&parse_mode=HTML&text=".$text_zadanie);

    // Записать содержимое в файл
    $data = $level;
    $fh = fopen($db, "w+");
    $success = fwrite($fh, $data);
    fclose($fh);
// Записать содержимое в файл
}  

$dom->clear();
unset($dom);
?>