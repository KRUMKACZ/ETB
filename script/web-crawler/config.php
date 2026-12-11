<?php
$fileData      = __DIR__ . '/../../files/data.txt';
$fileDataArray = is_readable($fileData) ? file($fileData, FILE_IGNORE_NEW_LINES) : []; // Вносим данный из файла в массив
$url           = $fileDataArray[6] ?? '';                      // Получаем ссылку на Json движка из массива

$headers   = [];
$headers[] = 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/70.0.3538.102 Safari/537.36';
$headers[] = 'Accept-Language: ru';
$headers[] = 'Connection: Keep-Alive';

return [
    'start_url'   => $url, // Начальный URL
    'headers'     => $headers,
    'cookie_file' => __DIR__ . '/../../files/cookies.txt', // Файл для хранения cookies
];
