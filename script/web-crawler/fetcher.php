<?php
function fetchPage($url, $isResource = false) {
    $config = require __DIR__ . '/config.php';
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, $config['user_agent']);
    
    // Куки для авторизации
    curl_setopt($ch, CURLOPT_COOKIEFILE, $config['cookie_file']);

    // Если это ресурс (CSS, JS, IMG), передаем заголовки
    if ($isResource) {
        curl_setopt($ch, CURLOPT_HEADER, true);
    }

    $response = curl_exec($ch);

    // Если это ресурс, нужно убрать заголовки HTTP
    if ($isResource) {
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $response = substr($response, $header_size);
    }

    curl_close($ch);

    return $response;
}


