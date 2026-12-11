<?php
    set_time_limit(0);

    $phpPath    = '/usr/bin/php'; // Проверь путь через `which php`
    $flagFile   = __DIR__ . '/../files/scriptStatus.txt';
    $logFile    = __DIR__ . '/../files/logFiles/script.log';
    $scriptFile = __DIR__ . '/../script/runner.php';

    if (! $scriptFile || ! file_exists($scriptFile)) {
        die("Ошибка: runner.php не найден!");
    }

    // Читаем статус из файла
    $status = file_exists($flagFile) ? trim(file_get_contents($flagFile)) : 'stop';

    // Запуск скрипта
    if (isset($_GET['action'])) {
        if ($_GET['action'] === 'start') {
            file_put_contents($flagFile, 'run');
            exec("nohup $phpPath $scriptFile > $logFile 2>&1 &");
        } elseif ($_GET['action'] === 'stop') {
            file_put_contents($flagFile, 'stop');
            exec("pkill -f 'php $scriptFile'");
        }
        header("Location: {$_SERVER['PHP_SELF']}");
        exit;
    }

    // Функция чтения последних строк лога
    function tailLog($file, $lines = 10)
    {
        if (! file_exists($file)) {
            return "Лог-файл отсутствует.";
        }

        $data = file($file);
        return implode("<br>", array_slice($data, -$lines));
    }
?>

<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap">

    <style>

    h2, h3 {
            font-weight: 500;
            font-size: 18px;
    }

    .status {
        font-size: 16px;
        margin-bottom: 20px;
        margin-top: 20px;
        padding: 4px 4px 4px 8px;
        border-radius: 4px;
        background:rgb(59, 100, 105); /* Светло-серый фон */
        color: #555; /* Темно-серый */
        font-weight: 500;
        width: 250px;
        color: #fff;
    }

    .status b {
        padding: 3px 8px;
        border-radius: 4px;
        font-weight: 600;
    }

    .buttons {
        display: flex;
        gap: 10px;
    }

    .buttons button {
        font-size: 14px;
        padding: 8px 20px;
        cursor: pointer;
        border: none;
        border-radius: 4px;
        font-weight: 500;
        transition: 0.2s;
    }

    .btn-start {
        background: #212529; /* Спокойный синий */
        color: #fff;
    }

    .btn-start:hover {
        background: #444B55;
    }

    .btn-stop {
        background: #888; /* Серебристый */
        color: #fff;
    }

    .btn-stop:hover {
        background: #777;
    }

    form {
        display: flex;
        justify-content: left;
        gap: 10px;
        margin-bottom: 15px;
        }

    button {
        font-size: 14px;
        padding: 6px 18px;
        min-width: 120px;
        cursor: pointer;
        border: 1px solid #b0b0b0;
        border-radius: 4px;
        background: #e0e0e0;
        color: #333;
        transition: 0.2s;
        }
    button:hover {
        background: #d6d6d6;
        }
    .log {
        text-align: left;
        width: 400px;
        border: 1px solid #b0b0b0;
        padding: 8px;
        color:#333;
        background: #f8f8f8;
        border-radius: 3px;
        font-size: 12px;
        line-height: 1.4;
        overflow: auto;
        max-height: 200px;
        margin-top: 15px;
        margin-left: 0; /* Лог прижат к левому краю */
    }
    </style>

<h2>Управление скриптом</h2>
<p class="status">
    Статус: <b><?php echo($status === 'run') ? 'Запущен ✅' : 'Остановлен ❌'; ?></b>
</p>

<form method="GET" class="buttons">
    <button type="submit" name="action" value="start" class="btn-start">▶ Старт</button>
    <button type="submit" name="action" value="stop" class="btn-stop">⏹ Стоп</button>
</form>

<h3>Последние 10 строк лога:</h3>
<div class="log"><?php echo tailLog($logFile); ?></div>

