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
    $settings = [];
    $unavailable = false;
    try {
        $store = new EtbDatabase();
        $db = $store->connect();
        $row = etbSettings($db);
        if ($row) {
            $settings = $row + ['password'=>etbEncounterPassword($store,$db,$row)];
        }
    } catch (Throwable) {
        $unavailable = true;
    }
    $report = etbCreateSession($settings,
        static fn() => etbCookieClient(defined('HEADER_BRAUSER') ? HEADER_BRAUSER : ['Accept-Language: ru']), $preview);
    unset($settings);
    if ($unavailable) $report['error'] = 'Проверьте схему SQLite и ключ Encounter. При потере ключа сохраните пароль заново.';
}
require __DIR__ . '/../template/cookieResult.php';
