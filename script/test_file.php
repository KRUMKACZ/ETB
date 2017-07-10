<?php

  define('HOST_DB', 'localhost');
   define('USER_DB', 'root');
   define('PASSWORD_DB', '');
   define('NAME_DB', 'EnTeleBot_DB');

    $mysqli = @new mysqli(HOST_DB, USER_DB, PASSWORD_DB, NAME_DB);
    if ($mysqli->connect_errno) exit('Ошибка соединения с БД');
    $mysqli->set_charset('utf8');

    if (isset($_POST['reg'])) {

        $login =  ($_POST['login']);
        $password =  ($_POST['password']);
        $server_game = ($_POST['server_game']);
        $nomber_game = ($_POST['nomber_game']);
        $nomber_level = ($_POST['nomber_level']);
        $id_chat = ($_POST['id_chat']);

        $game = "gameengines/encounter/play/";
        $link_game = array($server_game, $game, $nomber_game);
        $link_game = implode($link_game);

        $query = "INSERT INTO `ConfigAut`
        (`Login`, `Password`, `URL_Game`, `Domen`, `Chat_Id`)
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


<form name='reg' action='test_file.php' method='post'>
    <p>
        Логин: <input type='text' name='login' />
    </p>
    <p>
        Пароль: <input type='text' name='password' />
    </p>
    <p>
        Сервер игры: <input type='text' name='server_game' />
    </p>
        <p>
        Номер игры: <input type='text' name='nomber_game' />
    </p>
            <p>
        Номер уровня: <input type='text' name='nomber_level' />
    </p>
            <p>
        ID чата: <input type='text' name='id_chat' />
    </p>
    <p>
        <input type='submit' name='reg' value='Зарегистрироваться' />
    </p>
</form>

