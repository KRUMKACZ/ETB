<?php
require_once __DIR__ . '/../../function/panelGuard.php';
    // Путь к файлу с логами
    $logFile = __DIR__ . '/../../files/logFiles/auth_log.txt';

    // Проверка, существует ли файл с логами
    if (! file_exists($logFile)) {
        die("Лог-файл не найден.");
    }

    // Чтение содержимого файла
    $logs = file_get_contents($logFile) ?: '';
    $logs = preg_replace('/ \| Password:.*$/m', '', $logs);
    $logs = htmlspecialchars($logs, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // Разбиение на строки
    $logEntries = explode("\n", trim($logs));

    // Обратный порядок для отображения последних попыток авторизации в начале
    $logEntries = array_reverse($logEntries);
?>

<!DOCTYPE html>
<html lang='en'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width, initial-scale=1.0'>
<title>Authorization Logs</title>
<style>
        body {

            background-color: #f9f9f9;
            margin: 0;
            padding: 0;
        }
        h2 {
            text-align: left;
            color: fff;
            margin-bottom: 30px;
        }
        .container-aut {
            padding: 20px 20px 20px 0px;

        }
        .log-entry {
            border-bottom: 1px solid #ddd;
            padding: 10px 0px 0px 0px;
            margin-bottom: 5px;
        }
        .log-entry:last-child {
            border-bottom: none;
        }
        .log-entry span {
            font-weight: bold;
        }
      </style>
</head>
<body>

<div class='container-aut'>
<h2>Authorization Attempts</h2>

<?php
    $iconTrue = '<svg class="bi me-2" style="color: #fff;" width="18" height="18" fill="currentColor">
                    <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#arrow-right-square"></use>
                 </svg>';
        
    $iconFalse = '<svg class="bi me-2" width="18" height="18" fill="currentColor">
                    <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#backspace-reverse"></use>
                 </svg>';

    if (count($logEntries) > 0) {
        // Перебор записей в логе
        foreach ($logEntries as $logEntry) {
            $taf = trim(substr($logEntry, 0, 5));
            if ($taf == 'true') {
            $logEntry = mb_substr($logEntry, 7);
            echo "<div class='log-entry'>";
            echo "<p>" . $iconTrue . " " . $logEntry . "</p>";
            echo "</div>"; 
            } else {
            $logEntry = mb_substr($logEntry, 8);
            echo "<div class='log-entry'>";
            echo "<p>" . $iconFalse . " " . $logEntry . "</p>";
            echo "</div>";
            };
            
        }
    } else {
        echo "<p>No log entries found.</p>";
    }
?>

</div>
</body>
</html>
