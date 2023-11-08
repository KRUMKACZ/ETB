    <?php  
    $fileData = '../files/data.txt';    
    $fileDataArray = file($fileData, FILE_IGNORE_NEW_LINES); // Вносим данный из файла в массив
    $numberGame = $fileDataArray[7];

    function teleToLog($numberGame) {
      $log = date('Y-m-d H:i:s');
      $myFile = "../files/logFiles/timeGameLog/timeGameLog_$numberGame.txt";
      $fh = fopen($myFile, 'a') or die('can\'t open file');
      if ((is_array($log)) or (is_object($log)) or $log) {
        $updateArray = print_r($log, TRUE);
        fwrite($fh, $updateArray . "\n");
      } else {
        fwrite($fh, $log . "Лог пуст!" . "\n");
      }
      fclose($fh);
    }
    teleToLog($numberGame);
    ?>