 <link rel="stylesheet" href="../css/remodal.css">
 <script src="../js/sweetalert.js"></script>
 <script src="../js/post_header.js"></script>

 <?php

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

if (!empty($login) and !empty($password) and !empty($server_game) and !empty($nomber_game) and !empty($id_chat)) {
	echo "<div></div> <script>sweetSuccess();</script>";
} else {
	echo "<div></div> <script>sweetError();</script>";	
}

?>

