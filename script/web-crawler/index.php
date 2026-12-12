<?php
require_once __DIR__ . '/../../function/panelGuard.php';
require __DIR__ . '/fetcher.php';

$config = require __DIR__ . '/config.php';

// Получаем URL из GET-запроса или используем стартовую страницу
$url = isset($_GET['url']) ? $_GET['url'] : $config['start_url'];

// Определяем MIME-тип контента
if (!is_string($url) || $url === '') {
    http_response_code(400);
    return;
}
$ext = pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
$contentTypes = [
    'css' => 'text/css',
    'js' => 'application/javascript',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'svg' => 'image/svg+xml',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'ttf' => 'font/ttf',
    'otf' => 'font/otf',
    'eot' => 'application/vnd.ms-fontobject',
];

// Если запрашивается ресурс (CSS, JS, IMG) – отдаем с правильным Content-Type
if (isset($contentTypes[$ext])) {
    header("Content-Type: " . $contentTypes[$ext]);
    echo fetchPage($url, true); // Передаем true, чтобы обработать заголовки
    exit;
}

// Загружаем HTML
$html = fetchPage($url);

// Исправляем ВСЕ ссылки, чтобы они проходили через наш прокси
$html = preg_replace_callback('/(href|src)="([^"]+)"/', function ($matches) use ($url) {
    $absoluteUrl = filter_var($matches[2], FILTER_VALIDATE_URL) ? $matches[2] : rtrim($url, '/') . '/' . ltrim($matches[2], '/');
    return $matches[1] . '="index.php?url=' . urlencode($absoluteUrl) . '"';
}, $html);

// Устанавливаем заголовок для корректного отображения HTML
header("Content-Type: text/html; charset=UTF-8");

echo $html;
