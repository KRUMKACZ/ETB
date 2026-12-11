<?php

require_once __DIR__ . '/sendUserCode.php';

function sendUserBonusCode($text, $chatId, $levelNumber, $levelId)
{
    return sendUserCode($text, $chatId, $levelNumber, $levelId, true);
}
