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
    $command[] = '/bodo' . NAME_BOT;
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
