<?php

$urlLog = ($_POST['arrayLog']);
preg_match('|\d+|', $urlLog, $idGameTimeLog);

if ($urlLog != null) {

    $arrayLog = file($urlLog, FILE_IGNORE_NEW_LINES); // Вносим данный из файла в массив
    $resultCount = count($arrayLog);

    foreach ($arrayLog as $value) {
        $resultRound = round($value, 1); // Округление до 2х знаков

        if ($value >= 0.01 and $value < 0.2) {
            $workingTime_01++;
            if ($resultRound <= 0.1) {
                $roundTime_01++;
            } else {
                $roundTime_02++;
            }
        }
        if ($value >= 0.2 and $value < 0.3) {
            $workingTime_02++;
            if ($resultRound == 0.2) {
                $roundTime_02++;
            } else {
                $roundTime_03++;
            }
        }
        if ($value >= 0.3 and $value < 0.4) {
            $workingTime_03++;
            if ($resultRound == 0.3) {
                $roundTime_03++;
            } else {
                $roundTime_04++;
            }
        }
        if ($value >= 0.4 and $value < 0.5) {
            $workingTime_04++;
            if ($resultRound == 0.4) {
                $roundTime_04++;
            } else {
                $roundTime_05++;
            }
        }
        if ($value >= 0.5 and $value < 0.6) {
            $workingTime_05++;
            if ($resultRound == 0.5) {
                $roundTime_05++;
            } else {
                $roundTime_06++;
            }
        }
        if ($value >= 0.6 and $value < 0.7) {
            $workingTime_06++;
            if ($resultRound == 0.6) {
                $roundTime_06++;
            } else {
                $roundTime_07++;
            }
        }
        if ($value >= 0.7 and $value < 0.8) {
            $workingTime_07++;
            if ($resultRound == 0.7) {
                $roundTime_07++;
            } else {
                $roundTime_08++;
            }
        }
        if ($value >= 0.8 and $value < 0.9) {
            $workingTime_08++;
            if ($resultRound == 0.8) {
                $roundTime_08++;
            } else {
                $roundTime_09++;
            }
        }
        if ($value >= 0.9 and $value < 1) {
            $workingTime_09++;
            if ($resultRound == 0.9) {
                $roundTime_09++;
            } else {
                $roundTime_10++;
            }
        }
        if ($value >= 1 and $value < 1.5) {
            $workingTime_10++;
            if ($resultRound >= 1 and $resultRound < 1.5) {
                $roundTime_10++;
            } else {
                $roundTime_11++;
            }
        }
        if ($value >= 1.5 and $value < 2) {
            $workingTime_11++;
            if ($resultRound >= 1.5) {
                $roundTime_11++;
            }
        }
        if ($value >= 2) {
            $workingTime_12++;
        }

        $frequencyRange_01 = round((($roundTime_01 / $resultCount) * 100), 2);
        $frequencyRange_02 = round((($roundTime_02 / $resultCount) * 100), 2);
        $frequencyRange_03 = round((($roundTime_03 / $resultCount) * 100), 2);
        $frequencyRange_04 = round((($roundTime_04 / $resultCount) * 100), 2);
        $frequencyRange_05 = round((($roundTime_05 / $resultCount) * 100), 2);
        $frequencyRange_06 = round((($roundTime_06 / $resultCount) * 100), 2);
        $frequencyRange_07 = round((($roundTime_07 / $resultCount) * 100), 2);
        $frequencyRange_08 = round((($roundTime_08 / $resultCount) * 100), 2);
        $frequencyRange_09 = round((($roundTime_09 / $resultCount) * 100), 2);
        $frequencyRange_10 = round((($roundTime_10 / $resultCount) * 100), 2);
        $frequencyRange_11 = round((($roundTime_11 / $resultCount) * 100), 2);

    }
} elseif ($urlLog == '') {}

if ($urlLog != null) {
    $summ = array_sum($arrayLog);
    $m = $summ / $resultCount;
    $averageValue = round($m, 2); // Среднее значение

    $dispersionArray = array();
    foreach ($arrayLog as $value) {
        $dispersionArray[] = pow($value - $averageValue, 2);
    }
    $summDispersionArray = array_sum($dispersionArray);
    $dispersion = round($summDispersionArray / ($resultCount - 1), 4); // Дисперсия
    $standardDeviation = round(sqrt($dispersion), 2); // Среднеквадратическое отклонение
} elseif ($urlLog == '') {}

if ($urlLog != null) {
    $fileData = "../files/logFiles/timeGameLog/timeGameLog_$idGameTimeLog[0].txt";
    $timeStartFinishGame = file($fileData, FILE_IGNORE_NEW_LINES); // Вносим данный из файла в массив

    $datetimeStart = new DateTime($timeStartFinishGame[0]);
    $datetimeFinish = new DateTime($timeStartFinishGame[1]);
    $interval = $datetimeStart->diff($datetimeFinish);

    $day = $interval->format('%a') * 86400; // Кол-во дней
    $h = $interval->format('%h') * 3600; // Кол-во часов
    $i = $interval->format('%i') * 60; // Кол-во минут
    $s = $interval->format('%s'); // Кол-во секунд

    $resultSec = $day + $h + $i + $s;
    $estimatedIt = round($resultSec / 1, 0);

} elseif ($urlLog == '') {}

echo json_encode(array(
    'workingTime_01' => $workingTime_01,
    'workingTime_02' => $workingTime_02,
    'workingTime_03' => $workingTime_03,
    'workingTime_04' => $workingTime_04,
    'workingTime_05' => $workingTime_05,
    'workingTime_06' => $workingTime_06,
    'workingTime_07' => $workingTime_07,
    'workingTime_08' => $workingTime_08,
    'workingTime_09' => $workingTime_09,
    'workingTime_10' => $workingTime_10,
    'workingTime_11' => $workingTime_11,
    'workingTime_12' => $workingTime_12,
    'frequencyRange_01' => $frequencyRange_01,
    'frequencyRange_02' => $frequencyRange_02,
    'frequencyRange_03' => $frequencyRange_03,
    'frequencyRange_04' => $frequencyRange_04,
    'frequencyRange_05' => $frequencyRange_05,
    'frequencyRange_06' => $frequencyRange_06,
    'frequencyRange_07' => $frequencyRange_07,
    'frequencyRange_08' => $frequencyRange_08,
    'frequencyRange_09' => $frequencyRange_09,
    'frequencyRange_10' => $frequencyRange_10,
    'frequencyRange_11' => $frequencyRange_11,
    'averageValue' => $averageValue,
    'standardDeviation' => $standardDeviation,
));