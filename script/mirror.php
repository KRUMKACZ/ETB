<?php
session_start();
if (($_SESSION['authenticated'] ?? false) !== true) {
    header('Location: /login.php');
    exit;
}
session_write_close();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('Content-Type: text/html; charset=UTF-8');
require_once __DIR__ . '/../function/mirror.php';
require_once __DIR__ . '/../config/brauserConfig.php';

try {
    $file = __DIR__ . '/../files/data.txt';
    $cookies = __DIR__ . '/../files/cookies.txt';
    $settings = is_readable($file) ? file($file, FILE_IGNORE_NEW_LINES) : [];
    if (empty($settings[3]) || empty($settings[6])) {
        throw new RuntimeException('Сначала сохраните настройки игры.');
    }
    if (!is_readable($cookies) || !filesize($cookies)) {
        throw new RuntimeException('Нет файла сессии. Сначала создайте cookies.');
    }
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_HTTPHEADER => HEADER_BRAUSER,
        CURLOPT_COOKIEFILE => $cookies,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
    ]);
    [$finalUrl, $html] = mirrorPage($settings[3], $settings[6], fn($url) => mirrorGet($curl, $url));
    $origin = 'https://' . mirrorHost($finalUrl);
    // Изолированный просмотр без выполнения кода движка в панели ETB.
    header("Content-Security-Policy: sandbox; default-src 'none'; base-uri $origin; img-src $origin data:; style-src $origin 'unsafe-inline'; font-src $origin data:; form-action 'none'");
    echo '<!doctype html><meta charset="utf-8"><base href="',
        htmlspecialchars($finalUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '">';
    if (in_array(parse_url($finalUrl, PHP_URL_PATH), [null, '', '/'], true)) {
        echo '<p>Encounter перенаправил на главную страницу. Проверьте номер игры и доступ аккаунта.</p>';
    }
    echo $html;
} catch (RuntimeException $error) {
    http_response_code(502);
    echo '<meta charset="utf-8"><h2>Зеркало Encounter</h2><p>',
        htmlspecialchars($error->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '</p>';
}
