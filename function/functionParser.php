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

function sendPreformatted(int $chatId, string $result): bool
{
    $escaped = htmlspecialchars($result, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return sendInChat($chatId, "<pre>$escaped</pre>");
}
