<?php
function commands()
{
    $command = array();
    $command[] = '/start';
    $command[] = '/info';
    $command[] = '/help';
    $command[] = '/chatid';
    $command[] = '/abc';
    $command[] = '/morse';
    $command[] = '/bodo';
    $command[] = '/braille';
    $command[] = '/mendeleev';
    $command[] = '/gdoc';
    $command[] = '/avatar';
    $command[] = '/codesendon';
    $command[] = '/codesendoff';
    $command[] = '/codesendbonus';
    $command[] = '/opensectors';

    $command[] = '/start@' . NAME_BOT;
    $command[] = '/info@' . NAME_BOT;
    $command[] = '/help@' . NAME_BOT;
    $command[] = '/chatid@' . NAME_BOT;
    $command[] = '/abc@' . NAME_BOT;
    $command[] = '/morse@' . NAME_BOT;
    $command[] = '/bodo@' . NAME_BOT;
    $command[] = '/braille@' . NAME_BOT;
    $command[] = '/mendeleev@' . NAME_BOT;
    $command[] = '/gdoc@' . NAME_BOT;
    $command[] = '/avatar@' . NAME_BOT;
    $command[] = '/codesendon@' . NAME_BOT;
    $command[] = '/codesendoff@' . NAME_BOT;
    $command[] = '/codesendbonus@' . NAME_BOT;
    $command[] = '/opensectors@' . NAME_BOT;

    $command[] = '/покажи сиськи';
    $command[] = '';

    return $command;
}

// На входе уже нормализованный текст jsonTelegram. Чужие упоминания не являются кодами.
function etbCommandText(string $text): ?string
{
    if (!preg_match('~^(/\w+)@(\w+)(?=\s|$)~u', $text, $match)) {
        return $text;
    }
    return $match[2] === strtolower(NAME_BOT) ? $match[1] . substr($text, strlen($match[0])) : null;
}

// Эти команды работают без настроек игры и доступа к аккаунту Encounter.
function etbLocalCommand(string $text, int $chatId): bool
{
    if ($text === '/chatid' || $text === '/abc') {
        userRequestCommand($text, $chatId);
        return true;
    }
    if (!preg_match('~^/(elem|alf|cesar)(?:\s+(.*))?$~usD', $text, $match)) {
        return false;
    }
    $arg = trim(preg_replace('/\s+/u', ' ', $match[2] ?? ''));
    $usage = ['elem' => '/elem 27 20 49', 'alf' => '/alf 1 2 3', 'cesar' => '/cesar абв'];
    $name = $match[1];
    if ($arg === '' || ($name === 'elem' && !preg_match('/^\d+(?: \d+)*$/D', $arg))) {
        sendInChat($chatId, 'Пример команды: ' . $usage[$name]);
        return true;
    }
    if ($name === 'elem') {
        (new elementum($chatId))->numElementum($arg);
        return true;
    }
    $latin = preg_match('/[a-z]/', $arg);
    $russian = preg_match('/[а-яё]/u', $arg);
    $digits = $name === 'alf' && preg_match('/[0-9]/', $arg);
    if (!$latin && !$russian && !$digits) {
        sendInChat($chatId, 'Пример команды: ' . $usage[$name]);
    } elseif ($name === 'alf') {
        $alphabet = new alfabet($chatId);
        if ($digits) $alphabet->numAlf($arg);
        if ($latin) $alphabet->alfEn($arg);
        if ($russian) $alphabet->alfRu($arg);
    } else {
        $cipher = new cesar($chatId);
        if ($latin) $cipher->cesar($arg);
        if ($russian) $cipher->cesaRus($arg);
    }
    return true;
}
