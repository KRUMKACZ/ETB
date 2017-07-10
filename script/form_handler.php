<?php
/*
$login =  ($_POST['login']);               // Логин
$password =  ($_POST['password']);         // Пароль
$server_game = ($_POST['server_game']);    // Сервер игры
$nomber_game = ($_POST['nomber_game']);    // Номер игры
$nomber_level = ($_POST['nomber_level']);  // Номер увроня
$id_chat = ($_POST['id_chat']);            // ID чата Telegram

$game = "gameengines/encounter/play/";
$link_game = $server_game.$game.$nomber_game ;
$date = array($login, $password, $link_game, $server_game, $id_chat);


$file = '../files/data.txt';
$fp = fopen ($file, "w+");
foreach ($date as $output)
{
fwrite($fp, trim($output)."\r\n");
}
fclose($fp);

// НОМЕР УРОВНЯ
// Открываем файл
$db = '../files/level.txt';
// Записать уровня в файл
$fh = fopen($db, "w+");
$success = fwrite($fh, $nomber_level);
fclose($fh);
// Записать уровня содержимое в файл
// НОМЕР УРОВНЯ
*/

   define('HOST_DB', 'localhost');
   define('USER_DB', 'root');
   define('PASSWORD_DB', '');
   define('NAME_DB', 'EnTeleBot_DB');

   $mysqli = @new mysqli(HOST_DB, USER_DB, PASSWORD_DB, NAME_DB);
if ($mysqli->connect_errno) {
    exit ('Ошибка соединения с БД');
} else {
    $dbConnectTrue = 'Соеднинение с БД прошло успешно';
}
$mysqli->set_charset('utf8');

echo "$dbConnectTrue";

if (isset($_POST['selectConfig'])) {

$login =  ($_POST['login']);               // Логин
$password =  ($_POST['password']);         // Пароль
$server_game = ($_POST['server_game']);    // Сервер игры
$nomber_game = ($_POST['nomber_game']);    // Номер игры
$nomber_level = ($_POST['nomber_level']);  // Номер увроня
$id_chat = ($_POST['id_chat']);            // ID чата Telegram

$game = "gameengines/encounter/play/";
$link_game = $server_game.$game.$nomber_game ;

        $query = "INSERT INTO `ConfigAut`
        (`Login`, `Password`, `URL_Game`, `Domen`, `Chat_ID`)
        VALUES ('$login', '$password', '$link_game', '$server_game', '$id_chat')";
        $result = $mysqli->query($query);
    }

    $mysqli->close();
?>
<?php if (isset($result)) { ?>
    <?php if ($result) { ?>
        <p>Регистрация прошла успешно!</p>
    <?php } else { ?>
        <p>Ошибка при регистрации!</p>
    <?php } ?>
<?php } ?>

