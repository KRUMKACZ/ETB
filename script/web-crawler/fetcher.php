<?php
function fetchPage($url, $isResource = false) {
    $config = require __DIR__ . '/config.php';
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $config['headers']);
    
    // Куки для авторизации
    curl_setopt($ch, CURLOPT_COOKIEFILE, $config['cookie_file']);

    // Если это ресурс (CSS, JS, IMG), передаем заголовки
    if ($isResource) {
        curl_setopt($ch, CURLOPT_HEADER, true);
    }

    $response = curl_exec($ch);
    if (!is_string($response)) {
        http_response_code(502);
        return '';
    }

    // Если это ресурс, нужно убрать заголовки HTTP
    if ($isResource) {
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $response = substr($response, $header_size);
    }

    curl_close($ch);

    return $response;
}


