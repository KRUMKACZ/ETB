<!doctype html>
<html>
<head>
	<title>Статистика игры</title>
	<link rel="icon" type="image/png" href="../image/ico.ico" />
  	<link rel="stylesheet" href="../css/news_style.css">
  	<link rel="stylesheet" href="../css/questCss.css">
</head>

<body>

<?php 

$idGame = ($_POST['idGame']);
$domenGame = ($_POST['domenGame']);
$search = ($_POST['search']);
$logic = ($_POST['logic']);
$speed = ($_POST['speed']);
$olimp = ($_POST['olimp']);
$remove = ($_POST['remove']);
$exclude = ($_POST['exclude']);

$questtoolsUrl = 'http://questtools.herokuapp.com/gamestat/' . $idGame . '?domain=' . $domenGame;
$urlGet = $questtoolsUrl . '&Search=' . $search . '&Logic=' . $logic . '&Speeds=' . $speed . '&Olimp=' . $olimp . '&RemovedLevels=' . $remove . '&exclude=' . $exclude;

$questtoolsStatsGame = file_get_contents($urlGet);

include_once('../template/define/header.php');
echo $questtoolsStatsGame;
?>


<script>
document.getElementsByTagName('p')[0].style.display = 'none';
</script>

</body>
</html>