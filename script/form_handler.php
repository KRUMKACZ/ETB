 <link rel="stylesheet" href="../css/remodal.css">
 <script src="../js/sweetalert.js"></script>
 <script src="../js/post_header.js"></script>

 <?php

$login =  ($_POST['login']);             // Логин
$password =  ($_POST['password']);       // Пароль
$serverGame = ($_POST['serverGame']);    // Сервер игры
$nomberGame = ($_POST['nomberGame']);    // Номер игры
$nomberLevel = ($_POST['nomberLevel']);  // Номер увроня
$idСhat = ($_POST['idСhat']);            // ID полевого чата Telegram
$idСhatCore = ($_POST['idСhatCore']);    // ID штабного чата Telegram

$game = "gameengines/encounter/play/";
$json = "?json=1";
$linkJson = $serverGame.$game.$nomberGame.$json;
$linkGame = $serverGame.$game.$nomberGame;
$date = array($login, $password, $linkJson, $serverGame, $idСhat, $idСhatCore, $linkGame);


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
$success = fwrite($fh, $nomberLevel);
fclose($fh);
// Записать уровня содержимое в файл
// НОМЕР УРОВНЯ

if (!empty($login) and !empty($password) and !empty($serverGame) and !empty($nomberGame) and !empty($idСhat)) {
	echo "<div></div> <script>sweetSuccess();</script>";
} else {
	echo "<div></div> <script>sweetError();</script>";	
}

?>

