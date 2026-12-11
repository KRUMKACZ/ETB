<?php

// Правила Encounter. Не требуют файлов, Telegram или сетевого подключения.
function etbTransition($event)
{
    return in_array($event, [16, 18, 19, 20, 21, 22], true);
}

function etbFinished($event)
{
    return in_array($event, [6, 17], true);
}

function etbAllowedChat($chat, $game, $staff, $bonus = false)
{
    $id = (string) $chat;
    return preg_match('/^-?[1-9][0-9]*$/D', $id) === 1
        && ($id === trim((string) $game) || (!$bonus && $id === trim((string) $staff)));
}

function etbCode($text, $reply)
{
    if ($reply || !is_string($text) || !preg_match('~^/([^/\s][^\r\n]*)$~uD', trim($text), $m)) {
        return null;
    }
    // Не пересылать команды, адресованные другим ботам.
    return preg_match('/^\w+@\w+(?:\s|$)/u', $m[1]) ? null : mb_strtolower($m[1], 'UTF-8');
}

function etbRefusal($model, $bonus)
{
    if (($model->Event ?? null) !== 0) {
        return 'Нет активного уровня. Обновите состояние игры.';
    }
    $level = $model->Level ?? null;
    if (!is_int($level->LevelId ?? null) || $level->LevelId <= 0
        || !is_scalar($level->Number ?? null) || trim((string) $level->Number) === ''
        || ($level->IsPassed ?? null) !== false || ($level->Dismissed ?? null) !== false) {
        return 'Уровень закрыт или данные уровня неполные.';
    }
    if (!$bonus && ($level->HasAnswerBlockRule ?? null) !== false) {
        if (($level->HasAnswerBlockRule ?? null) !== true || !is_int($level->BlockDuration ?? null)) {
            return 'Не удалось проверить блокировку ввода.';
        }
        if ($level->BlockDuration > 0) {
            return '🔒 Ввод заблокирован ещё на ' . $level->BlockDuration . ' сек.';
        }
    }
    return null;
}

// null означает отсутствие подтверждения. Повторять POST автоматически нельзя.
function etbVerdict($model, $id, $bonus, $code, $combined = false)
{
    $event = $model->Event ?? null;
    if ($event !== 0 && !etbTransition($event) && !etbFinished($event)) {
        return null;
    }
    $action = $model->EngineAction ?? null;
    if (($action->LevelId ?? null) !== $id) {
        return null;
    }
    $fields = $bonus ? ['BonusAction'] : ($combined ? ['LevelAction', 'BonusAction'] : ['LevelAction']);
    $result = null;
    foreach ($fields as $field) {
        $item = $action->$field ?? null;
        if (isset($item->Answer) && (!is_string($item->Answer)
            || mb_strtolower($item->Answer, 'UTF-8') !== mb_strtolower($code, 'UTF-8'))) {
            continue;
        }
        $flag = $item->IsCorrectAnswer ?? null;
        if ($flag === true) {
            return true;
        }
        if ($field === $fields[0] && $flag === false) {
            $result = false;
        }
    }
    return $result;
}
