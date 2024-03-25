<!DOCTYPE html>
<html>

<head>
    <title>EnTeleBot</title>
    <link rel="icon" type="image/png" href="../image/ico.png" />

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

    <!-- Optional own CSS -->
    <link rel="stylesheet" href="../css/common-style.css">

    <!-- Latest compiled and minified JavaScript -->
    <script src='../js/jquery-3.3.1.min.js'></script>

    <!-- Timer -->
    <script>
    $(function() {

        function AjaxContent() {
            $.ajax({
                url: '../script/main.php',
                cache: false,
                timeout: 3500,
                success: function(data) {
                    $("#result").html(data);
                    clearTimeout(timerId);
                    timer();
                },
                error: function(xhr) {
                    //alert("Ошибка: " + xhr.status + " " + xhr.statusText);
                }
            });

            ////////////////////////////////////////////////////////////////////////
            // Контр таймер

            function reloadLocation() {
                location.reload(true);
                //alert("Контр таймер"); // УБРАТЬ СООБЩЕНИЕ ПОСЛЕ ТЕСТИРОВАНИЯ СКРИПТА!!!!!!!!!!
            }
            var timerId = setTimeout(reloadLocation, 4000);

            // Контр таймер
            ////////////////////////////////////////////////////////////////////////
            //return false;
        }

        function timer() {
            setTimeout(AjaxContent, 600); // 600 по умолчанию
        }
        timer();
    });
    </script>
    <!-- Timer -->
</head>

<body>

    <?php include_once 'define/sidebar.php';?>

    <div class="container">
        <div id="result">

        </div>
        <div class="row">
            <div class="col-6">
                <button id="endGame" class="submit submit_rob" name="timeLog" type="submit" value="">На
                    главную</button>
            </div>
        </div>
    </div>

    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '../template/define/footer.php';?>
    <script src="../js/commonScripts.js"></script>
</body>

</html>