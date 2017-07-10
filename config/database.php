<?php
$mysqli = @new mysqli(HOST_DB, USER_DB, PASSWORD_DB, NAME_DB);
if ($mysqli->connect_errno) {
    exit ('Ошибка соединения с БД');
} else {
    $dbConnectTrue = 'Соеднинение с БД прошло успешно';
}

$mysqli->set_charset('utf8');
$mysqli->close();
?>