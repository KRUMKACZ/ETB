<?php
require_once __DIR__ . '/../function/panelCookies.php';

function curl_get(string $url, ?PDO $db = null, ?int $revision = null): string|false
{
    static $curl = null, $scope = null;
    try {
        $store = new EtbDatabase();
        $row = etbCookieSnapshot($db ?? $store->connect(), $url, $revision);
        if (!$row) {
            $curl = $scope = null;
            return false;
        }
        // Новая игра, аккаунт или повторная авторизация требуют нового клиента.
        $current = [$url, $row['revision'], hash('sha256', $row['ciphertext'])];
        if (!$curl || $scope !== $current) {
            $curl = curl_init();
            $scope = $current;
        } else {
            curl_reset($curl);
        }
        if (!$curl || !etbApplyCookies($curl,$store,$row)) {
            $curl = null;
            return false;
        }
    } catch (Throwable) {
        $curl = null;
        error_log('ETB: не удалось загрузить сессию Encounter для опроса.');
        return false;
    }

    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => HEADER_BRAUSER,
        CURLOPT_TIMEOUT => 2,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $result = curl_exec($curl);
    if ($result === false || curl_getinfo($curl, CURLINFO_HTTP_CODE) !== 200) {
        $curl = null;
        return false;
    }
    return $result;
}
