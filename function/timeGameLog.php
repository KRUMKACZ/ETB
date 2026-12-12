<?php
require_once __DIR__ . '/../function/panelGuard.php';
$fileData = '../files/data.txt';
$fileDataArray = is_readable($fileData) ? file($fileData, FILE_IGNORE_NEW_LINES) : []; // Вносим данный из файла в массив
if (!isset($fileDataArray[7])) {
    return;
}
$numberGame = $fileDataArray[7];

function teleToLog($numberGame)
{
    $log = date('Y-m-d H:i:s');
    $myFile = "../files/logFiles/timeGameLog/timeGameLog_$numberGame.txt";
    $fh = fopen($myFile, 'a') or die('can\'t open file');
    if ((is_array($log)) or (is_object($log)) or $log) {
        $updateArray = print_r($log, true);
        fwrite($fh, $updateArray . "\n");
    } else {
        fwrite($fh, $log . "Лог пуст!" . "\n");
    }
    fclose($fh);
}
teleToLog($numberGame);

?>