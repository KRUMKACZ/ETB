<?php

function requestToTelegram($data, $type = 'sendMessage', &$rejected = null)
{
    $rejected = false;
    if (class_exists(EtbLease::class, false)) EtbLease::heartbeat();
    $curl = curl_init(API_URL . $type);
    if (!$curl) {
        return false;
    }
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 10,
    ]);
    $raw = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $reply = is_string($raw) ? json_decode($raw) : null;
    $rejected = $status === 400 && ($reply->ok ?? null) === false;
    return $status === 200 && ($reply->ok ?? null) === true;
}
