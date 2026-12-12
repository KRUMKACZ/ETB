<?php
require_once __DIR__ . '/function/panelSession.php';
require_once __DIR__ . '/function/panelAuth.php';
etbSession();
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'; object-src 'none'");
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
if (($_SESSION['authenticated'] ?? false) === true) {
    header('Location: /index.php', true, 303);
    exit;
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$username = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!etbCheckToken()) {
        http_response_code(403);
        $error = 'Форма устарела. Введите данные ещё раз.';
    } else {
        $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $counter = __DIR__ . '/files/login-' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local') . '.txt';
        set_error_handler(static function () {
            throw new RuntimeException('Ошибка хранилища панели.');
        });
        try {
            $result = etbAttempt($counter, fn() => etbAuthenticate(etbCredentialPath(), $username, $password), time());
        } catch (Throwable $e) {
            error_log('ETB: проверьте доступ к файлу учётных записей, каталогам arrays и files.');
            $result = 503;
        } finally {
            restore_error_handler();
        }
        if ($result === 200 || $result === 401) {
            $name = $result === 200 ? preg_replace('/[\x00-\x1f\x7f|]/', '', $username) : '—';
            $log = ($result === 200 ? 'true' : 'false') . ' | Date: ' . date('d-m-Y H:i:s') . ' | Login: ' . $name . "\n";
            $logPath = __DIR__ . '/files/logFiles/auth_log.txt';
            if (is_dir(dirname($logPath)) && @file_put_contents($logPath, $log, FILE_APPEND | LOCK_EX) === false) {
                error_log('ETB: журнал авторизации недоступен.');
            }
        }
        if ($result === 200 && session_regenerate_id(true)) {
            $_SESSION = ['authenticated' => true, 'lastSeen' => time(), 'csrf' => bin2hex(random_bytes(32))];
            header('Location: /index.php', true, 303);
            exit;
        }
        http_response_code($result === 200 ? 503 : $result);
        $error = match ($result) {
            401 => 'Неверный логин или пароль.',
            429 => 'Слишком много попыток. Попробуйте через 5 минут.',
            default => 'Вход временно недоступен. Проверьте настройки панели.',
        };
    }
}
$token = $_SESSION['csrf'];
session_write_close();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101519">
    <title>Вход в панель · EnTeleBot</title>
    <link rel="icon" href="/image/ico.png">
    <link rel="stylesheet" href="/css/login.css?v=405">
    <script defer src="/js/login.js?v=405"></script>
</head>
<body>
<main>
    <section class="login" aria-labelledby="heading">
        <div class="brand"><svg viewBox="0 0 40 40" width="36" height="36" aria-hidden="true"><rect width="40" height="40" rx="11" fill="currentColor"/><path d="M7 18 33 8l-9 25-6-10 8-9-11 7z" fill="#102120"/></svg>EnTeleBot</div>
        <div class="body">
            <h1 id="heading">Вход в панель</h1>
            <p>Используйте учётную запись EnTeleBot.</p>
            <?php if ($error !== ''): ?>
                <p class="notice" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <form method="post" action="/login.php">
                <input type="hidden" name="csrf" value="<?= $token ?>">
                <label for="username">Логин</label>
                <div class="field">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-8 16-8 16 0"/></svg>
                    <input id="username" name="username" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="256" placeholder="Введите логин" value="<?= htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                </div>
                <label for="password">Пароль</label>
                <div class="field">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3m-5 5v2"/></svg>
                    <input type="password" id="password" name="password" autocomplete="current-password" maxlength="4096" placeholder="Введите пароль" required>
                    <button id="reveal" type="button" aria-controls="password" aria-label="Показать пароль" aria-pressed="false" hidden>
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M2 12Q12 -4 22 12 12 28 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3 3l18 18"/></svg>
                    </button>
                </div>
                <div id="caps" role="status" hidden>Включён Caps Lock</div>
                <button type="submit">Войти <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-6-6 6 6-6 6"/></svg></button>
            </form>
        </div>
    </section>
</main>
<footer>© 2016–<?= date('Y') ?> ARENA.EN.CX <span>v4.0.5</span></footer>
</body>
</html>
