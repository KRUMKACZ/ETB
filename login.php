<?php
    session_start();

    // Путь к файлу с логинами и паролями
    define('CREDENTIALS_FILE', 'arrays/credentials.txt');
    $logFile = 'files/logFiles/auth_log.txt';

    // Функция для записи логов в файл
    function logAttempt($username, $aut)
    {
        global $logFile;
        // Получаем текущую дату и время
        $date = date('d-m-Y H:i:s');

        // Формируем строку для записи
        $logString = "$aut | Date: $date | Login: $username\n";

        // Читаем текущие данные файла
        $existingLogs = is_readable($logFile) ? file_get_contents($logFile) : '';

        // Добавляем новую строку в начало
        $newLogs = $logString . $existingLogs;

        // Записываем все обратно в файл
        file_put_contents($logFile, $newLogs);
    }

    // Обработка формы
    $error = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        if (authenticate($username, $password)) {
            // Устанавливаем флаг авторизации в сессии
            $aut = 'true';
            logAttempt($username, $aut); // Записываем результат авторизации true
            $_SESSION['authenticated'] = true;
            header('Location: index.php'); // Перенаправление на главную страницу
            exit();
        } else {
            $aut = 'false';
            logAttempt($username, $aut); // Записываем результат авторизации false
            $error = 'Incorrect login or password!';
        }
    }

    // Функция проверки логина и пароля
    function authenticate($username, $password)
    {
        if (! file_exists(CREDENTIALS_FILE)) {
            return false;
        }

        $credentials = file(CREDENTIALS_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($credentials ?: [] as $line) {
            if (!str_contains($line, ':')) {
                continue;
            }
            [$storedUsername, $storedPassword] = explode(':', trim($line), 2);
            if ($username === $storedUsername && $password === $storedPassword) {
                return true;
            }
        }
        return false;
    }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EnTeleBot</title>
    <link rel="stylesheet" href="css/login.css">
    <link rel="icon" type="image/png" href="../image/ico.png" />
</head>
<body>
    <div class="login-container">
        <h2>Login to the site</h2>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label for="username">Login:</label>
                <input type="text" id="username" name="username" placeholder="Enter your username" required>
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit">Sign In</button>
        </form>
    </div>
</body>
</html>
