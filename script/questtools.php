<?php
require_once __DIR__ . '/../function/panelGuard.php';
?>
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

$idGame = is_string($_POST['idGame'] ?? null) ? $_POST['idGame'] : '';
$domenGame = is_string($_POST['domenGame'] ?? null) ? $_POST['domenGame'] : '';
$search = is_string($_POST['search'] ?? null) ? $_POST['search'] : '';
$logic = is_string($_POST['logic'] ?? null) ? $_POST['logic'] : '';
$speed = is_string($_POST['speed'] ?? null) ? $_POST['speed'] : '';
$olimp = is_string($_POST['olimp'] ?? null) ? $_POST['olimp'] : '';
$remove = is_string($_POST['remove'] ?? null) ? $_POST['remove'] : '';
$exclude = is_string($_POST['exclude'] ?? null) ? $_POST['exclude'] : '';

if ($idGame === '' || $domenGame === '') {
    return;
}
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