<!DOCTYPE html>
<html>

<head>
    <title>Настройка робота</title>
    <link rel="icon" type="image/png" href="../image/ico.png" />

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="../css/bootstrap/bootstrap.rtl.min.css">

    <!-- Optional own CSS -->
    <link rel="stylesheet" href="../css/common-style.css">
    <link rel="stylesheet" href="../css/statistic.css">
    <link rel="stylesheet" href="../libraries/chartistJs/chartist.css">
    <link rel="stylesheet" href="../css/remodal.css">

    <!-- Latest compiled and minified JavaScript -->
    <script src="../js/bootstrap/bootstrap.min.js"></script>
    <script src="../js/autoUrl.js"></script>
    <script src="../js/sweetalert.js"></script>
    <script src="../js/post_header.js"></script>
    <script src="../js/jquery-3.7.1.min.js"></script>
</head>

<?php $vEnTeleBot = '3.4 240324';?>

<script>
    window.addEventListener('load', () => {
        $("#content-ajax").load('/template/tmp_setting-form.php');
    });

    window.onload = function () { // При загрузке страницы
        let parent = document.getElementById('nav'); //Ищем элемент по id nav (Навигационная панель)
        let a = parent.getElementsByTagName('a');
        // Из этого элемента ищем элементы с тегом а.
        // Ищем именно в parent, чтобы не попали туда другие ссылки

        for(let i = 0; i < a.length; i++) { // Перебираем все элементы
            a[i].addEventListener('click', function () { // При нажатии на кнопку
                event.preventDefault(); // Убираем стандартное действие (Переход по ссылке)
                let href = a[i].href; // Получаем аттрибут href элемента
                $("#content-ajax").empty().load(href); // Очищаем элемент и подгружаем нужный файл.
            })
        }

        let copyright = document.getElementById('copyright'); //Ищем элемент по id nav (Навигационная панель)
        let urlCopyright = copyright.getElementsByTagName('a');

        urlCopyright[0].addEventListener('click', function () { // При нажатии на кнопку
                event.preventDefault(); // Убираем стандартное действие (Переход по ссылке)
                let href = urlCopyright[0].href; // Получаем аттрибут href элемента
                $("#content-ajax").empty().load(href); // Очищаем элемент и подгружаем нужный файл.
        })
    }
</script>

<body>

    <div class="container-fluid">
        <div class="row flex-nowrap">

            <div class="col-auto col-md-3 col-xl-2 px-sm-2 d-md-block sidebar collapse sidebar-1">
                <div class="d-flex flex-column flex-shrink-0 p-3 text-white bg-dark slide-bar">
                    <?php include_once 'define/sidebar.php';?>
                </div>
            </div>

            <div class="col py-3">
                <!--Body content-->
                <div id="content-ajax" class="container-padding">
                </div>
                <?php /*include_once $_SERVER['DOCUMENT_ROOT'] . '/template/define/footer.php'; */?>
            </div>
        </div>
    </div>

    <script src="../../js/bootstrap/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../js/commonScripts.js"></script>
</body>
</html>