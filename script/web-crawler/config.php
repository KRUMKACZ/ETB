<?php
require_once __DIR__ . '/../../function/panelSettings.php';
$url = etbCurrentSettings()['game_url'] ?? '';

$headers   = [];
$headers[] = 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/70.0.3538.102 Safari/537.36';
$headers[] = 'Accept-Language: ru';
$headers[] = 'Connection: Keep-Alive';

return [
    'start_url'   => $url, // Начальный URL
    'headers'     => $headers,
    'cookie_file' => __DIR__ . '/../../files/cookies.txt', // Файл для хранения cookies
];
