<?php

function sendInChat($chatId, $data)
{
    $data = array(
        'text' => $data,
        'chat_id' => $chatId,
        'parse_mode' => 'HTML',
    );
    return requestToTelegram($data);
}
