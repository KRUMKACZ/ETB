<!DOCTYPE html>
<html>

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
                    <form class="myform" name="myform" method="post" action="../script/ngrok.php">
                        <p><i><input class="input" type="text" name="ngrok" id="" value="URL Forwarding"></i></p>
                        <p><button class="send_buttom" name="send" type="submit">Установить</button></p>
                    </form>
                </div>

                <div class="col-md-6">
                    <p>В консоли Ngrok необходимо прописать:</p>
                    <textarea id='coords' class='styleCoordes' readonly>ngrok http --host-header=ETB 80</textarea>
                    <div id='coordsButton' class='styleCoordesButton' type='button'>Copy</div>
                    <br>
                    <br>
                    <p>Сервер с SSL серитификатом установить через форму слева (/ в конце обязателен!!!)</p>
                    <p>Пример: <i style="color: #00FF00;"> https://0ddd-5-173-139-87.ngrok-free.app/</i></p>
                </div>
            </div>

            <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/template/define/footer.php';?>

        </div>
    </div>

    <script>
    coordsButton.onclick = function() {
        coords.select();
        document.execCommand('copy');
        coords.append('');
    };

    $('textarea.styleCoordes').css({
        'background-color': 'transparent',
        'width': '420px',
        'height': '28px',
        'border': '1px solid #26ac9d',
        'float': 'left',
        'color': '#00FF00',
        'line-height': '22px',
        'fontSize': '14px',
        'text-align': 'center',
        'resize': 'none'
    });

    $('div.styleCoordesButton').css({
        'width': '62px',
        'height': '28px',
        'background-color': 'transparent',
        'border': '1px solid #26ac9d',
        'color': '#FFF',
        'float': 'left',
        'cursor': 'pointer',
        'fontSize': '14px',
        'text-align': 'center',
        'line-height': '26px'
    });
    </script>

</body>

</html>