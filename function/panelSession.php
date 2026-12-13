<?php

function etbSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('ETBPANEL');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'domain' => '', 'secure' => $https,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    if (!session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'use_trans_sid' => 0])) {
        http_response_code(503);
        exit;
    }
    header('Cache-Control: no-store');
    if (isset($_SESSION['lastSeen']) && time() - $_SESSION['lastSeen'] > 7200) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (($_SESSION['authenticated'] ?? false) === true) {
        require_once __DIR__ . '/panelAuth.php';
        try {
            if (!etbValidUser((new EtbDatabase())->connect(), $_SESSION)) {
                $_SESSION = [];
                session_regenerate_id(true);
                return;
            }
        } catch (Throwable) {
            http_response_code(503);
            exit('Не удалось проверить сессию. Проверьте подключение к SQLite и версию схемы.');
        }
        $_SESSION['lastSeen'] = time();
    }
}

function etbCheckToken(): bool
{
    $token = $_POST['csrf'] ?? null;
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function etbRequirePanel(bool $redirect = false): void
{
    etbSession();
    if (($_SESSION['authenticated'] ?? false) !== true) {
        if ($redirect) {
            header('Location: /login.php', true, 303);
        } else {
            http_response_code(401);
            echo 'Войдите в панель EnTeleBot.';
        }
        exit;
    }
    session_write_close();
}
