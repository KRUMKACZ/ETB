<?php

function requestToTelegram($data, $type = 'sendMessage', &$rejected = null, &$retryAt = null)
{
    static $cooldown = 0, $curl = null;
    $rejected = false;
    $retryAt = 0;
    if ($cooldown > time()) {
        $retryAt = $cooldown;
        return false;
    }
    if (class_exists(EtbLease::class, false)) EtbLease::heartbeat();
    if ($curl) curl_reset($curl);
    else $curl = curl_init();
    if (!$curl) {
        return false;
    }
    curl_setopt_array($curl, [
        CURLOPT_URL => API_URL . $type,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 10,
    ]);
    $raw = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $errno = curl_errno($curl);
    if ($errno) $curl = null;
    $reply = is_string($raw) ? json_decode($raw) : null;
    $rejected = $status === 400 && ($reply->ok ?? null) === false;
    if ($status === 200 && ($reply->ok ?? null) === true) return true;
    if ($status === 429) {
        $retryAt = $cooldown = time() + max(1, (int)($reply->parameters->retry_after ?? 3));
    }
    error_log("ETB Telegram $type: HTTP $status, cURL $errno");
    return false;
}
