<!DOCTYPE html>

<html>

<head>
    <title>EnTeleBot</title>
    <link rel="icon" type="image/png" href="../image/ico.ico" />
    <!-- Latest compiled and minified CSS -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">

    <!-- Optional theme -->
    <link rel="stylesheet" href="../css/news_style.css">
    <link rel="stylesheet" href="../css/ngrok.css">

    <!-- Новый стиль -->
    <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

    <!-- Latest compiled and minified JavaScript -->
    <script src="../js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>

    <link rel="stylesheet" href="../libraries/chartistJs/chartist.css">
    <script src="../libraries/chartistJs/chartist.min.js"></script>
    <script src="../libraries/chartistJs/plugin/chartist-plugin-pointlabels.js"></script>

    <style type="text/css">
    .select {
        background-color: #FFFFFF;
        border: 1px solid #CCCCCC;
        color: #000;
        border-radius: 2px;
        cursor: pointer;
        height: 26px;
        overflow: hidden;
        padding: 2px;
        position: relative;
        text-align: left;
        vertical-align: middle;
        width: 360px;
    }
    </style>

</head>

<body>

    <?php
include_once 'define/header.php';
include_once '../script/statistics.php';
?>

    <div class="container">
        <div class="row content_one_ngrok">
            <?php
$dir = '../files/logFiles/gamesLog/';
$urlFilesLog = scandir($dir);
$numFilesLog = count($urlFilesLog);

$urlArray = array();
for ($i = 2; $i < $numFilesLog; $i++) {
    $urlArray[] = $dir . $urlFilesLog[$i];
}
?>
            <div class="col-md-6">
                <form class="myform" name="myform" method="post" action="<?=$_SERVER['self'];?>">

                    <div class="fileform">
                        <div class="selectbutton">Файл логов:</div>
                        <br>
                        <select class="select" name="arrayLog" />
                        <option></option>
                        <?php
foreach ($urlArray as $value) {
    echo "<option>" . $value . "</option>";
}
?>
                        </select>

                        <br>
                    </div>

                    <p><button class="send_buttom" name="send" type="submit">Расчитать</button></p>
                </form>
            </div>

            <div class="col-md-6"></div>
        </div>

        <div class="row content_one_ngrok">
            <div class="col-md-8">
                <p>Время выполнения скрипта (сек.)</p>
                <div class="ct-chart ct-golden-section" id="statistics" style="color: #fff;"></div>
                <script>
                var res02 = "<?php echo $result02 ?>";
                var res03 = "<?php echo $result03 ?>";
                var res04 = "<?php echo $result04 ?>";
                var res05 = "<?php echo $result05 ?>";
                var res06 = "<?php echo $result06 ?>";
                var res07 = "<?php echo $result07 ?>";
                var res08 = "<?php echo $result08 ?>";
                var res09 = "<?php echo $result09 ?>";
                var res115 = "<?php echo $result115 ?>";
                var res1152 = "<?php echo $result1152 ?>";
                var res2 = "<?php echo $result2 ?>";

                new Chartist.Line('#statistics', {
                    labels: [0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9, 1, 1.5, 2],
                    series: [
                        [<?php echo $result01 ?>, <?php echo $result02 ?>,
                            res03, res04, res05, res06, res07, res08, res09,
                            res115, res1152, res2
                        ]
                    ]
                });
                </script>
            </div>

            <div class="col-md-4">
                <br>
                <br>
                <p>Total: <input class='styleCoordes' placeholder="<?php echo $resultCount ?>" readonly></input></p>

                <p> 0.1 s.: <input class='styleCoordes' placeholder="<?php echo $result01 ?>"></input></p>
                <p> 0.2 s.: <input class='styleCoordes' placeholder="<?php echo $result02 ?>"></input></p>
                <p> 0.3 s.: <input class='styleCoordes' placeholder="<?php echo $result03 ?>"></input></p>
                <p> 0.4 s.: <input class='styleCoordes' placeholder="<?php echo $result04 ?>"></input></p>
                <p> 0.5 s.: <input class='styleCoordes' placeholder="<?php echo $result05 ?>"></input></p>
                <p> 0.6 s.: <input class='styleCoordes' placeholder="<?php echo $result06 ?>"></input></p>
                <p> 0.7 s.: <input class='styleCoordes' placeholder="<?php echo $result07 ?>"></input></p>
                <p> 0.8 s.: <input class='styleCoordes' placeholder="<?php echo $result08 ?>"></input></p>
                <p> 0.9 s.: <input class='styleCoordes' placeholder="<?php echo $result09 ?>"></input></p>
                <p> 1 - 1,5 s.: <input class='styleCoordes' placeholder="<?php echo $result115 ?>"></input></p>
                <p> 1,51 - 2 s.: <input class='styleCoordes' placeholder="<?php echo $result1152 ?>"></input></p>
                <p> 2+ s.: <input class='styleCoordes' placeholder="<?php echo $result2 ?>"></input></p>
            </div>

        </div>

        <div class="row content_one_ngrok">
            <div class="col-md-6">
                <p>Полигон частот %</p>
                <div class="ct-chart ct-golden-section statFert" id="statisticsFertilize" style="color: #fff;"></div>
                <script>
                var procent01 = "<?php echo $procent01 ?>";
                var procent02 = "<?php echo $procent02 ?>";
                var procent03 = "<?php echo $procent03 ?>";
                var procent04 = "<?php echo $procent04 ?>";
                var procent05 = "<?php echo $procent05 ?>";
                var procent06 = "<?php echo $procent06 ?>";
                var procent07 = "<?php echo $procent07 ?>";
                var procent08 = "<?php echo $procent08 ?>";
                var procent09 = "<?php echo $procent09 ?>";
                var procent115 = "<?php echo $procent115 ?>";
                var procent1152 = "<?php echo $procent1152 ?>";

                new Chartist.Line('#statisticsFertilize', {
                    labels: [0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9, 1, 1.5, 3],
                    series: [
                        [procent01, procent02, procent03, procent04, procent05, procent06,
                            procent07, procent08, procent09, procent115, procent1152
                        ]
                    ],
                }, {
                    high: 100,
                    low: 0,
                    fullWidth: true,
                    plugins: [
                        Chartist.plugins.ctPointLabels({
                            textAnchor: ' ', // middle
                            fill: 'white',
                        })
                    ]
                });
                </script>
            </div>


            <div class="col-md-6">
                <p>Среднее значение и среднеквадратическое отклонение</p>
                <div class="ct-chart ct-golden-section statFert" id="rO" style="color: #fff;"></div>
                <script type="text/javascript">
                var data = {
                    labels: ['M', 'Sqrt'],
                    series: [
                        [<?php echo $m ?>, <?php echo $rO ?>]
                    ]
                };

                var options = {
                    high: 1.5,
                    seriesBarDistance: 15,
                    plugins: [
                        Chartist.plugins.ctPointLabels({
                            textAnchor: ' ', // middle
                            fill: 'white',
                            labelOffset: {
                                x: 0,
                                y: -170
                            },
                        })
                    ]
                };

                new Chartist.Bar('#rO', data, options);
                </script>
            </div>
        </div>

        <div class="row content_one_ngrok">
            <div class="col-md-6">
                <p>Абсолютное время работы скрипта и кол-во запросов</p>
                <div class="ct-chart ct-golden-section statFert" id="TimeGame" style="color: #fff;"></div>
                <script type="text/javascript">
                var data = {
                    labels: ['Время игры', 'Расчетное к-во запросов', 'Кол-во запросов ботом'],
                    series: [
                        [<?php echo $resultSec ?>, <?php echo $estimatedIt ?>, <?php echo $resultCount ?>]
                    ]
                };

                var options = {
                    seriesBarDistance: 15,
                    plugins: [
                        Chartist.plugins.ctPointLabels({
                            textAnchor: ' ', // middle
                            fill: 'white',
                            labelOffset: {
                                x: 0,
                                y: -170
                            },
                        })
                    ]
                };

                new Chartist.Bar('#TimeGame', data, options);
                </script>
            </div>
        </div>


        <?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/template/define/footer.php';
?>

    </div>

</body>

</html>