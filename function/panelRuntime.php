<?php
// Файл должен разбираться и старым PHP до подключения остальных модулей.
if (PHP_VERSION_ID < 80100) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store');
    exit('Сайт EnTeleBot использует PHP ' . PHP_VERSION .
        '. Выберите PHP 8.4 для домена в настройках веб-сервера и перезапустите его. Версия PHP в терминале может отличаться.');
}
