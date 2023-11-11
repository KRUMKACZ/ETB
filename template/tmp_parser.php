<!DOCTYPE html>

<html>

<head>
    <title>EnTeleBot</title>
    <link rel="icon" type="image/png" href="../image/ico.png" />
    <!-- Latest compiled and minified CSS -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/form_main.css">

    <!-- Optional theme -->
    <link rel="stylesheet" href="../css/news_style.css">

    <!-- Новый стиль -->
    <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

    <!-- Latest compiled and minified JavaScript -->
    <!-- <script src='../js/bootstrap.min.js'></script>-->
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
                    $(".resultPars").html(data);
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

    <script>
    $(document).on('click', '#timeLog', function() {
        $.ajax({
            url: '../function/timeGameLog.php',
            cache: false,
            success: function(data) {
                location.href = '/';
            }
        });
    });
    </script>


</head>

<body>
    <?php
	include_once('define/header.php');
	?>

    <div class="container">
        <div class="resultPars">

        </div>
        <div class="row content_five">
            <div class="col-6">
                <button id="timeLog" class="submit submit_rob" name="timeLog" type="submit" value="">На
                    главную...</button>
            </div>
        </div>
    </div>



</body>

</html>