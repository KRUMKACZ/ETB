<?php
declare(strict_types=1);
require_once __DIR__.'/panelSettings.php';

function etbEncounterTls(CurlHandle $client): void
{
    // Учитываем явно заданный администратором набор доверенных CA.
    if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')
        && trim((string) ini_get('curl.cainfo')) === '') {
        curl_setopt($client, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    }
}

function etbCookieKey(EtbDatabase $store): string
{
    return hash_hkdf('sha256', etbEncounterKey($store, false), 32, 'EnTeleBot/Encounter/cookies/v1');
}

function etbCookieLines(CurlHandle $client, array $rows): void
{
    curl_setopt($client, CURLOPT_COOKIEFILE, '');
    foreach ($rows as $row) {
        if (!is_string($row) || substr_count($row, "\t") !== 6 || strpbrk($row,"\r\n\0") !== false
            || !curl_setopt($client, CURLOPT_COOKIELIST, $row)) {
            throw new RuntimeException('cURL не смог загрузить сессию.');
        }
    }
}

function etbStoreCookies(EtbDatabase $store, PDO $db, array $settings, array $rows): void
{
    $plain = implode("\n", $rows);
    $iv = random_bytes(12);
    $aad = $settings['engine_url']."\n".$settings['engine_login'];
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', etbCookieKey($store), OPENSSL_RAW_DATA, $iv, $tag, $aad);
    if (!$cipher || !$rows) throw new RuntimeException('Не удалось зашифровать сессию.');
    $db->beginTransaction();
    try {
        $q = $db->prepare('INSERT OR REPLACE INTO encounter_session(id,ciphertext,cookie_count,verified_at)
            SELECT 1,CAST(? AS BLOB),?,? FROM settings WHERE id=1 AND revision=? AND engine_url=? AND engine_login=?');
        $blob = $iv.$tag.$cipher;
        $q->execute([$blob,count($rows),time(),$settings['revision'],$settings['engine_url'],$settings['engine_login']]);
        if ($q->rowCount() !== 1 || $db->query('SELECT ciphertext FROM encounter_session WHERE id=1')->fetchColumn() !== $blob) {
            throw new RuntimeException('Настройки изменились или запись сессии не подтверждена.');
        }
        $db->commit();
    } finally {
        if ($db->inTransaction()) $db->rollBack();
    }
}

function etbCookieSnapshot(PDO $db, string $url, ?int $revision): ?array
{
    $row = $db->query('SELECT s.engine_url,s.engine_login,s.revision,c.ciphertext
        FROM settings s JOIN encounter_session c ON c.id=s.id WHERE s.id=1')->fetch(PDO::FETCH_ASSOC);
    if (!$row || !str_starts_with($url,$row['engine_url']) || ($revision !== null && $row['revision'] !== $revision)) return null;
    return $row;
}

function etbApplyCookies(CurlHandle $client, EtbDatabase $store, array $row): bool
{
    $blob = $row['ciphertext'];
    if (strlen($blob) <= 28) return false;
    $plain = openssl_decrypt(substr($blob,28), 'aes-256-gcm', etbCookieKey($store),
        OPENSSL_RAW_DATA,substr($blob,0,12),substr($blob,12,16),$row['engine_url']."\n".$row['engine_login']);
    if (!$plain) return false;
    etbEncounterTls($client);
    // curl_reset сохраняет cookie engine. Убираем в том числе Set-Cookie предыдущего ответа.
    if (!curl_setopt($client, CURLOPT_COOKIELIST, 'ALL')) return false;
    etbCookieLines($client,explode("\n",$plain));
    return (bool)curl_getinfo($client, CURLINFO_COOKIELIST);
}

function etbLoadCookies(CurlHandle $client, string $url, ?int $revision = null): bool
{
    try {
        $store = new EtbDatabase();
        $row = etbCookieSnapshot($store->connect(),$url,$revision);
        return $row && etbApplyCookies($client,$store,$row);
    } catch (Throwable) {
        error_log('ETB: не удалось прочитать сессию Encounter из SQLite.');
        return false;
    }
}
