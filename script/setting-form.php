<?php

include_once '../arrays/keys.php';

function autoloder($class)
{
    $file = "../classes/{$class}.class.php";
    if (file_exists($file)) {
        require_once $file;
    }
}

spl_autoload_register('autoloder'); // Загружаем автолодер для классов

foreach (['login', 'password', 'serverGame', 'nomberGame', 'nomberLevel', 'idСhat', 'idСhatCore', 'keyBot', 'teamId'] as $field) {
    if (!is_string($_POST[$field] ?? null) || preg_match('/[\r\n]/', $_POST[$field])) {
        echo json_encode(['msg' => 'ERROR']);
        return;
    }
}
$login = ($_POST['login']); // Логин
$password = ($_POST['password']); // Пароль
$serverGame = ($_POST['serverGame']); // Сервер игры
$nomberGame = ($_POST['nomberGame']); // Номер игры
$nomberLevel = ($_POST['nomberLevel']); // Номер увроня
$idСhat = ($_POST['idСhat']); // ID полевого чата Telegram
$idСhatCore = ($_POST['idСhatCore']); // ID штабного чата Telegram
$keyBot = ($_POST['keyBot']); // Ключ доступа к боту
$teamId = ($_POST['teamId']); // Id команды в движке

$serverGame = rtrim($serverGame, '/') . '/';
$linkJson = $serverGame . "gameengines/encounter/play/" . $nomberGame . "?json=1";
$linkGame = $serverGame . "gameengines/encounter/play/" . $nomberGame;
$date = array($login, $password, $linkJson, $serverGame, $idСhat, $idСhatCore, $linkGame, $nomberGame, $teamId);

if (is_array($dataKeyBot ?? null) && in_array($keyBot, $dataKeyBot)
    && $login !== '' && $password !== '' && $serverGame !== '/' && ctype_digit($nomberGame) && $idСhat !== '') {
    $linkFileData = '../files/data.txt'; // Адрес файла
    $writeArrayData = new fWriteDb($linkFileData); // Создаем экземпляр класса и передаем ему адрес файла
    $writeArrayData->writeArray($date); // Записываем номер уровня в файл

    $levelFile = '../files/level.txt'; // Адрес файла
    $fileWriteLevel = new fWriteDb($levelFile); // Создаем экземпляр класса и передаем ему адрес файла
    $fileWriteLevel->write($nomberLevel); // Записываем номер уровня в файл

    $messageIdFile = '../files/messageId.txt'; // Адрес файла
    $messageId = new fWriteDb($messageIdFile); // Создаем экземпляр класса и передаем ему адрес файла
    $messageId->write('0'); // Записываем номер уровня в файл

    if (!empty($login) and !empty($password) and !empty($serverGame) and !empty($nomberGame) and !empty($idСhat)) {
        echo json_encode(array('msg'=>'SUCCESS'));
    } else {
        echo json_encode(array('msg'=>'ERROR'));
    }
} else {
    echo json_encode(array('msg'=>'ERROR'));
}
