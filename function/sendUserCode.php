<?php

require_once __DIR__ . '/gameRules.php';

function sendUserCode($text, $chatId, $levelNumber, $levelId, $bonus = false)
{
    global $gameSettings, $jsonObj;
    $field = $bonus ? 'BonusAction.Answer' : 'LevelAction.Answer';
    $payload = ['LevelId' => $levelId, 'LevelNumber' => $levelNumber, $field => $text];
    $response = sendCodeReturningResult($payload, $gameSettings['json_url']);
    $model = is_string($response) ? json_decode($response) : null;
    $combined = ($jsonObj->Level->HasAnswerBlockRule ?? null) === false;
    $result = etbVerdict($model, $levelId, $bonus, $text, $combined);
    $label = $bonus ? 'Бонус' : 'Код';
    $code = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    if ($result === null) {
        $message = "⚠️ $label <b>$code</b> — результат неизвестен. Проверьте историю в Encounter перед повторным вводом.";
    } else {
        $message = ($result ? '✅ ' : '⛔️ ') . "$label <b>$code</b>" . ($result ? ' принят.' : ' не принят.');
        if ($model->Event === 0 && ($model->Level->LevelId ?? null) === $levelId
            && isset($model->Level->RequiredSectorsCount, $model->Level->SectorsLeftToClose)
            && is_array($model->Level->Sectors ?? null)) {
            $message .= "\n" . sectorsCount($model);
        }
    }
    return sendInChat($chatId, $message);
}
