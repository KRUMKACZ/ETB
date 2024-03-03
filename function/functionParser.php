<?php

function sendPhotoInChat($chatId, $imageUrl)
{
    $data = array(
        'chat_id' => $chatId,
        'photo' => $imageUrl,
    );
    requestToTelegram($data, 'sendPhoto');
}

function sendInChatLocation($chatId)
{
    $data = array(
        'title' => "Минск",
        'address' => "Авроровская 2",
        'latitude' => "53.861288",
        'longitude' => "27.561984",
        'chat_id' => $chatId,
    );
    requestToTelegram($data, 'sendVenue');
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