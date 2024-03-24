<!DOCTYPE html>
<html lang="en">

<head>
    <title>EnTeleBot</title>
    <link rel="icon" type="image/png" href="../image/ico.png" />
    <!-- Latest compiled and minified CSS -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">

    <!-- Optional theme -->
    <link rel="stylesheet" href="../css/news-style.css">
    <link rel="stylesheet" href="../css/ngrok.css">

    <!-- Новый стиль -->
    <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

    <!-- Latest compiled and minified JavaScript -->
    <script src="../js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>

</head>

<body>

<div class="main">
        <?php include_once 'define/sidebar.php';?>

    <div class="container">
        <div class="row content_one_ngrok">
            <div class="col-md-6">
                <form class="myform" name="myform" method="post" action="../script/questtools.php">
                    <p><i><input class="input" type="text" name="idGame" id="" placeholder="ID Game"></i></p>
                    <p><i><input class="input" type="text" name="domenGame" id="" placeholder="Domen game"></i></p>

                    <p><i><input class="input" type="text" name="search" id="" placeholder="Поиск"></i></p>
                    <p><i><input class="input" type="text" name="logic" id="" placeholder="Логика"></i></p>
                    <p><i><input class="input" type="text" name="speed" id="" placeholder="Доезды"></i></p>
                    <p><i><input class="input" type="text" name="olimp" id="" placeholder="Олимпийка"></i></p>
                    <p><i><input class="input" type="text" name="remove" id="" placeholder="Снятые уровни"></i></p>
                    <p><i><input class="input" type="text" name="exclude" id="" placeholder="Исключить уровни"></i></p>

                    <p><button class="send_buttom" name="send" type="submit">Результат</button></p>
                </form>
            </div>

            <div class="col-md-6">
                <p>Домен игры вводить без протокола и слеша в конце в виде: arena.en.cx</p>
                <p>Номера уровней вводить цифрами через запяту: 1,2,3,4...</p>

            </div>
        </div>

        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/template/define/footer.php';?>

    </div>
</div>

</body>

</html>