<?php

// Скопируйте в telegramConfig.php. Задайте ETB_BOT_TOKEN либо заполните пустую строку только в локальной копии.
define('BOT_TOKEN', trim(getenv('ETB_BOT_TOKEN') ?: ''));
if (BOT_TOKEN === '') {
    error_log('EnTeleBot: отсутствует токен Telegram.');
    if (PHP_SAPI !== 'cli') {
        http_response_code(503);
    }
    exit(1);
}

define('API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');
define('NAME_BOT', 'newentelebot');
