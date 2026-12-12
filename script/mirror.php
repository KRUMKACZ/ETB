<?php
require_once __DIR__ . '/../function/panelSession.php';
etbSession();
if (($_SESSION['authenticated'] ?? false) !== true) {
    header('Location: /login.php');
    exit;
}
$pageKey = $_GET['page'] ?? null;
$history = $_SESSION['mirror'] ?? [];
session_write_close();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('Content-Type: text/html; charset=UTF-8');
require_once __DIR__ . '/../function/mirrorView.php';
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
    $scope = hash('sha256', $settings[3] . "\n" . $settings[6] . "\n" . $settings[0] . "\n" . ($settings[8] ?? ''));
    $pages = ($history['scope'] ?? null) === $scope ? $history['pages'] : [];
    $start = mirrorDestination($pages, $pageKey, $settings[6]);
    [$finalUrl, $html] = mirrorPage($settings[3], $start, fn($url) => mirrorGet($curl, $url));

    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (!preg_match('/^(?:[a-z0-9._-]+|\[[0-9a-f:]+\])(?::\d+)?$/iD', $host)) {
        throw new RuntimeException('Не удалось определить адрес панели ETB.');
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $endpoint = ($https ? 'https://' : 'http://') . $host . '/script/mirror.php';
    if ($pageKey !== null) {
        $endpoint .= '?page=' . $pageKey;
    }
    if (!mb_check_encoding($html, 'UTF-8')) {
        $html = mb_convert_encoding($html, 'UTF-8', 'Windows-1251');
    }
    $links = [];
    $view = mirrorRender($html, $finalUrl, $endpoint, $links);

    // Не держим блокировку PHP-сессии во время запроса к Encounter.
    etbSession();
    if (($_SESSION['authenticated'] ?? false) !== true) {
        session_write_close();
        http_response_code(403);
        exit;
    }
    $previous = ($_SESSION['mirror']['scope'] ?? null) === $scope ? $_SESSION['mirror']['pages'] : [];
    $_SESSION['mirror'] = ['scope' => $scope, 'pages' => array_slice($links + $previous, 0, 1500, true)];
    session_write_close();

    // Статические файлы запрашивает браузер напрямую, без cookies бота.
    header("Content-Security-Policy: sandbox; default-src 'none'; base-uri https:; img-src https: data:; style-src https: 'unsafe-inline'; font-src https: data:; form-action 'none'; frame-ancestors 'none'");
    header('Referrer-Policy: no-referrer');
    if (in_array(parse_url($finalUrl, PHP_URL_PATH), [null, '', '/'], true) && $pageKey === null) {
        $view = preg_replace('~<body\b[^>]*>~i', '$0<p>Encounter перенаправил на главную страницу. Проверьте номер игры и доступ аккаунта.</p>', $view, 1);
    }
    echo $view;
} catch (RuntimeException $error) {
    http_response_code(502);
    echo '<meta charset="utf-8"><h2>Зеркало Encounter</h2><p>',
        htmlspecialchars($error->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '</p>';
}
