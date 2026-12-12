<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/cookieSession.php';
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');
$report = null;
$preview = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!etbCheckToken()) {
        http_response_code(403);
        exit('Сессия устарела. Обновите страницу панели.');
    }
    $config = __DIR__ . '/../config/brauserConfig.php';
    if (is_readable($config)) {
        require_once $config;
    }
    $settings = @file(__DIR__ . '/../files/data.txt', FILE_IGNORE_NEW_LINES);
    $report = etbCreateSession($settings ?: [], __DIR__ . '/../files/cookies.txt',
        static fn() => etbCookieClient(defined('HEADER_BRAUSER') ? HEADER_BRAUSER : ['Accept-Language: ru']), $preview);
}
require __DIR__ . '/../template/cookieResult.php';
