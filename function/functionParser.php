<?php

function sendPhotoInChat($chatId, $imageUrl)
{
    $data = array(
        'chat_id' => $chatId,
        'photo' => $imageUrl,
    );
    return requestToTelegram($data, 'sendPhoto');
}

function sendInChatCoordinates($chatId, $coordinates)
{
    $data = array(
        'latitude' => $coordinates[1],
        'longitude' => $coordinates[4],
        'chat_id' => $chatId,
    );
    return requestToTelegram($data, 'sendLocation');
}

function sendInChatMarkDown($chatId, $data)
{
    $data = array(
        'text' => "`$data`",
        'chat_id' => $chatId,
        'parse_mode' => 'MARKDOWN',
    );
    return requestToTelegram($data);
}

function sendInChat($chatId, $data)
{
    $data = array(
        'text' => $data,
        'chat_id' => $chatId,
        'parse_mode' => 'HTML',
    );
    return requestToTelegram($data);
}
