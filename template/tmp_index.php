<!DOCTYPE html>
<html>

<head>
    <title>Настройка робота</title>
    <link rel="icon" type="image/png" href="../image/ico.png" />

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

    <!-- Optional own CSS -->
    <link rel="stylesheet" href="../css/common-style.css">
    <link rel="stylesheet" href="../css/statistic.css">
    <link rel="stylesheet" href="../libraries/chartistJs/chartist.css">
    <link rel="stylesheet" href="../css/remodal.css">

    <!-- Latest compiled and minified JavaScript -->
    <script src="../js/autoUrl.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/sweetalert.js"></script>
    <script src="../js/post_header.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
</head>

<script>
    window.addEventListener('load', () => {
        $("#content-ajax").load('/template/tmp_setting-form.php');
    });

    window.onload = function () { // При загрузке страницы
        let parent = document.getElementById('nav'); //Ищем элемент по id nav (Навигационная панель)
        let a = parent.getElementsByTagName('a');
        // Из этого элемента ищем элементы с тегом а.
        // Ищем именно в parent, чтобы не попали туда другие ссылки

        for(let i = 0; i < a.length; i++){ // Перебираем все элементы
            a[i].addEventListener('click', function () { // При нажатии на кнопку
                event.preventDefault(); // Убираем стандартное действие (Переход по ссылке)
                let href = a[i].href; // Получаем аттрибут href элемента
                $("#content-ajax").empty().load(href); // Очищаем элемент и подгружаем нужный файл.
            })
        }
    }
</script>

<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <?php include_once 'define/sidebar.php';?>
                </div>
            </div>

            <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!--Body content-->
                <div id="content-ajax" class="row container-padding">
                </div>
                <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/template/define/footer.php';?>
            </div>
        </div>
    </div>
    <script src="../../js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../js/commonScripts.js"></script>
</body>
</html>