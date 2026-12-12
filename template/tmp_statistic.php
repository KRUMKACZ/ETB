<?php
require_once __DIR__ . '/../function/panelGuard.php';
?>
    <script src="../libraries/chartistJs/chartist.min.js"></script>
    <script src="../libraries/chartistJs/plugin/chartist-plugin-pointlabels.js"></script>

    <script>
function botWorkingTime() {
    new Chartist.Line('#statistics', {
        labels: [0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9, 1, 1.5, 2],
        series: [
            [
                workingTime_01 = answer.workingTime_01,
                workingTime_02 = answer.workingTime_02,
                workingTime_03 = answer.workingTime_03,
                workingTime_04 = answer.workingTime_04,
                workingTime_05 = answer.workingTime_05,
                workingTime_06 = answer.workingTime_06,
                workingTime_07 = answer.workingTime_07,
                workingTime_08 = answer.workingTime_08,
                workingTime_09 = answer.workingTime_09,
                workingTime_10 = answer.workingTime_10,
                workingTime_11 = answer.workingTime_11,
                workingTime_12 = answer.workingTime_12
            ]
        ]
    });
}

function botfrequencyRange() {
    new Chartist.Line('#statisticsFertilize', {
        labels: [0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9, 1, 1.5, 2],
        series: [
            [
                frequencyRange_01 = answer.frequencyRange_01,
                frequencyRange_02 = answer.frequencyRange_02,
                frequencyRange_03 = answer.frequencyRange_03,
                frequencyRange_04 = answer.frequencyRange_04,
                frequencyRange_05 = answer.frequencyRange_05,
                frequencyRange_06 = answer.frequencyRange_06,
                frequencyRange_07 = answer.frequencyRange_07,
                frequencyRange_08 = answer.frequencyRange_08,
                frequencyRange_09 = answer.frequencyRange_09,
                frequencyRange_10 = answer.frequencyRange_10,
                frequencyRange_11 = answer.frequencyRange_11,
                frequencyRange_12 = answer.frequencyRange_12
            ]
        ]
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
}

function standardDeviation() {
    let data = {
        labels: ['M', 'Sqrt'],
        series: [
            [
                averageValue = answer.averageValue,
                standardDeviation = answer.standardDeviation
            ]
        ]
    };

    let options = {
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

    new Chartist.Bar('#standardDeviation', data, options);
}

$(document).ready(function() {
    $("#calculation").click(
        function() {
            calculationStat('statisticForm', 'statistics.php');
            return false;
        }
    );
});

function calculationStat(statisticForm, url) {
    $.ajax({
        url: '../script/statistics.php',
        type: 'POST',
        dataType: "html",
        cache: false,
        data: jQuery("#" + statisticForm).serialize(),
        success: function(response) {
            answer = jQuery.parseJSON(response);
            botWorkingTime(answer);
            botfrequencyRange(answer);
            standardDeviation(answer);
            showTimeGame(answer);
        }
    });
}

botWorkingTime(answer = 0);
botfrequencyRange(answer = 0);
//standardDeviation();
    </script>

    <?php
$urlArray = array_map('basename', glob(__DIR__ . '/../files/logFiles/gamesLog/logGames_*.txt') ?: []);
?>

    <div class="col-md-6">
        <form id="statisticForm" class="statistic-form" name="statisticForm" method="post" action="">
            <div class="fileform">
                <div class="selectbutton">Файл логов:</div>
                <br>
                <select class="select" name="arrayLog">
                    <option></option>
                    <?php
                        foreach ($urlArray as $value) {
                             echo "<option>" . htmlspecialchars($value, ENT_QUOTES, "UTF-8") . "</option>";
                        }
                    ?>
                </select>
                <br>
            </div>
        </form>
        <p><button id="calculation" class="send_buttom" name="send" type="submit">Расчитать</button></p>
    </div>

    <div class="col-md-6"></div>
    </div>

    <div class="row content_statistic">
        <div class="col-md-12">
            <p>Время выполнения скрипта (сек.)</p>
            <div id="statistics" class="ct-chart ct-golden-section" style="color: #fff;"></div>
        </div>
    </div>

    <div class="row content_statistic">

        <div class="col-md-6">
            <p>Полигон частот %</p>
            <div id="statisticsFertilize" class="ct-chart ct-golden-section statFert" style="color: #fff;">
            </div>
        </div>

        <div class="col-md-6">
            <p>Среднее значение и среднеквадратическое отклонение</p>
            <div id="standardDeviation" class="ct-chart ct-golden-section statFert" style="color: #fff;">
            </div>
        </div>

    </div>

    <div class="row content_statistic">

        <div class="col-md-6">
            <p>Абсолютное время работы скрипта и кол-во запросов</p>
            <div class="ct-chart ct-golden-section statFert" id="TimeGame" style="color: #fff;"></div>
            <script type="text/javascript">
            function showTimeGame(stats) {
            var data = {
                labels: ['Время игры (с)', 'Максимум циклов при паузе 1,5 с', 'Циклов в журнале'],
                series: [
                    [stats.duration, stats.duration == null ? null : Math.ceil(stats.duration / 1.5), stats.resultCount]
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
            }
            </script>
        </div>

    </div>