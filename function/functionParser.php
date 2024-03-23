<?php

function sendPhotoInChat($chatId, $imageUrl)
{
    $data = array(
        'chat_id' => $chatId,
        'photo' => $imageUrl,
    );
    requestToTelegram($data, 'sendPhoto');
}

function sendInChatCoordinates($chatId, $coordinates)
{
    $data = array(
        'latitude' => $coordinates[1],
        'longitude' => $coordinates[4],
        'chat_id' => $chatId,
    );
    requestToTelegram($data, 'sendLocation');
}

function sendInChatMarkDown($chatId, $data)
{
    $data = array(
        'text' => "`$data`",
        'chat_id' => $chatId,
        'parse_mode' => 'MARKDOWN',
    );
    requestToTelegram($data);
}

function sendInChat($chatId, $data)
{
    $data = array(
        'text' => $data,
        'chat_id' => $chatId,
        'parse_mode' => 'HTML',
    );
    requestToTelegram($data);
}
