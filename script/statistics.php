<?php

  $urlLog = ($_POST['arrayLog']);
  preg_match('|\d+|', $urlLog, $idGameTimeLog);

  if ($urlLog != NULL) {

      $arrayLog = file($urlLog, FILE_IGNORE_NEW_LINES); // Вносим данный из файла в массив
      $resultCount = count($arrayLog);

      foreach ($arrayLog as $value) {
        if ($value >= 0.01 and $value < 0.2) {
          $result01++;
        } 
        if ($value >= 0.2 and $value < 0.3) {
          $result02++;
        } 
        if ($value >= 0.3 and $value < 0.4) {
          $result03++;
        } 
        if ($value >= 0.4 and $value < 0.5) {
          $result04++;
        }
        if ($value >= 0.5 and $value < 0.6) {
          $result05++;
        }
        if ($value >= 0.6 and $value < 0.7) {
          $result06++;
        }
        if ($value >= 0.7 and $value < 0.8) {
          $result07++;
        }
        if ($value >= 0.8 and $value < 0.9) {
          $result08++;
        }
        if ($value >= 0.9 and $value < 1) {
          $result09++;
        }
        if ($value >= 1 and $value < 1.5) {
          $result115++;
        }
        if ($value >= 1.5 and $value < 2) {
          $result1152++;
        }
        if ($value >= 2) {
          $result2++;
        }
      }
  } elseif ($urlLog == '') {}


  if ($urlLog != NULL) {

      foreach ($arrayLog as $value) {
        $resultRound = round($value, 1); // Округление до 2х знаков

        if ($resultRound <= 0.1) {
          $var01++;
        }
        if ($resultRound == 0.2) {
          $var02++;
        } 
        if ($resultRound == 0.3) {
          $var03++;
        } 
        if ($resultRound == 0.4) {
          $var04++;
        }
        if ($resultRound == 0.5) {
          $var05++;
        }
        if ($resultRound == 0.6) {
          $var06++;
        }
        if ($resultRound == 0.7) {
          $var07++;
        }
        if ($resultRound == 0.8) {
          $var08++;
        }
        if ($resultRound == 0.9) {
          $var09++;
        }
        if ($resultRound >= 1 and $resultRound < 1.5) {
          $var115++;
        }
        if ($resultRound >= 1.5) {
          $var1152++;
        }

        $procent01 = round((($var01 / $resultCount) * 100), 2);
        $procent02 = round((($var02 / $resultCount) * 100), 2);
        $procent03 = round((($var03 / $resultCount) * 100), 2);
        $procent04 = round((($var04 / $resultCount) * 100), 2);
        $procent05 = round((($var05 / $resultCount) * 100), 2);
        $procent06 = round((($var06 / $resultCount) * 100), 2);
        $procent07 = round((($var07 / $resultCount) * 100), 2);
        $procent08 = round((($var08 / $resultCount) * 100), 2);
        $procent09 = round((($var09 / $resultCount) * 100), 2);
        $procent115 = round((($var115 / $resultCount) * 100), 2);
        $procent1152 = round((($var1152 / $resultCount) * 100), 2);
      }
  } elseif ($urlLog == '') {}
   

  if ($urlLog != NULL) {
    $summ = array_sum($arrayLog);         
    $m = $summ / $resultCount;
    $m = round($m, 2); // Среднее значение
    
    $dispersionArray = array();
    foreach ($arrayLog as $value) {
          $dispersionArray[] = pow($value - $m, 2 );
    }
    $summDispersionArray = array_sum($dispersionArray); 
    $dispersion = round($summDispersionArray / ($resultCount - 1), 4); // Дисперсия
    $rO = round(sqrt($dispersion), 2); // Среднеквадратическое отклонение
  } elseif ($urlLog == '') {}

  if ($urlLog != NULL) {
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

?>

