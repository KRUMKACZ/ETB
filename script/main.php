<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelMonitor.php';
if (PHP_SAPI !== 'cli' && !defined('ETB_BROWSER_TICK')) {
    http_response_code(405);
    return;
}
require_once __DIR__ . '/autorise.php';
require_once __DIR__ . '/../config/telegramConfig.php';
require_once __DIR__ . '/../config/brauserConfig.php';
require_once __DIR__ . '/../function/functionParser.php';
require_once __DIR__ . '/../function/requestToTelegram.php';
require_once __DIR__ . '/../function/sectorsCount.php';
require_once __DIR__ . '/../function/statusGame.php';
require_once __DIR__ . '/../classes/jsonParser.class.php';

// false — нет корректного ответа движка. Пауза и занятая блокировка не являются ошибкой.
function etbMonitorTick(PDO $monitorDb): bool
{
    $start = hrtime(true);
    if (PHP_SAPI !== 'cli' && etbRunnerActive($monitorDb)) return true;
    $gameSettings = etbSettings($monitorDb);
    if (!$gameSettings) return true;
    $numberGame = (string)$gameSettings['game_number'];
    if (etbPaused($monitorDb, $numberGame)) return true;
    $tickLock = EtbLease::acquire($monitorDb, 'monitor');
    if (!$tickLock) return true;
    try {
        if (!etbMonitorCurrent($monitorDb, $gameSettings['revision'])) return true;
        $delivery = etbPrepareGame($monitorDb, $gameSettings);
        $jsonObj = new jsonParser($gameSettings['json_url'], $monitorDb, $gameSettings['revision']);
        if (!etbMonitorCurrent($monitorDb, $gameSettings['revision'])) return true;
        $jsonObj->jsonDecode();
        $state = $jsonObj->Event;
        $chatId = (string)$gameSettings['game_chat_id'];
        if (!is_int($state) || !$chatId || !$numberGame) {
            return false;
        }
        $previous = $delivery->event();
        $event = $state === 0 ? 'Игра в активном состоянии' : statusGame($state);
        try {
            $activeLevel = $state === 0 ? ($jsonObj->json->Level ?? null) : null;
            etbMonitorSnapshot($monitorDb, $numberGame, [
                'state'=>$state, 'event'=>strip_tags((string)$event),
                'level'=>$activeLevel->Number ?? null, 'title'=>$activeLevel->Name ?? null,
                'timeout'=>$activeLevel ? ($activeLevel->TimeoutSecondsRemain ?? $jsonObj->timeout) : null,
                'remaining'=>$activeLevel->SectorsLeftToClose ?? null,
                'required'=>$activeLevel->RequiredSectorsCount ?? null,
                'latency'=>round((hrtime(true)-$start)/1e6)
            ], PHP_SAPI === 'cli' ? 'runner' : 'browser');
        } catch (Throwable $e) {
            error_log('ETB: не удалось обновить состояние мониторинга.');
        }
        if (etbFinished($state)) {
            if (!etbFinished($previous) && sendInChat($chatId, 'GAME END')) {
                $delivery->notify($state);
            }
        } elseif ($state === 5) {
            if ($previous !== 5) {
                $delivery->notify(5);
            }
        } elseif ($state === 0) {
            $level = $jsonObj->json->Level ?? null;
            if (!is_int($level->LevelId ?? null) || $level->LevelId <= 0 || !is_scalar($level->Number ?? null) || trim((string)$level->Number) === ''
                || !empty($level->IsPassed) || !empty($level->Dismissed)) {
                echo 'Ожидание актуального уровня.';
                return true;
            }
            if ($previous !== 0 && ((!etbFinished($previous) && $previous !== 5)
                || sendInChat($chatId, 'GAME START'))) {
                $delivery->notify(0);
            }
            $levelNumber = $jsonObj->LevelNumber;
            $newLevel = $delivery->needsTask((string)$levelNumber);
            $source = $jsonObj->task;
            $hash = is_string($source) ? hash('xxh3', ($jsonObj->taskLineBreaks ? '1' : '0').$source) : null;
            if ($newLevel) {
                if (!is_string($jsonObj->task)) {
                    echo 'Ожидание текста задания.';
                    return true;
                }
                $sectorsCount = '—';
                $timeoutSend = $jsonObj->timeout > 0
                    ? '⏱ Автопереход через ' . round($jsonObj->timeout / 60, 2) . ' мин.'
                    : 'Нет автоперехода';
                if (is_array($level->Sectors ?? null) && isset($level->RequiredSectorsCount, $level->SectorsLeftToClose)) {
                    $sectorsCount = sectorsCount($jsonObj->json);
                }
                $prepared = TaskFormatter::format($jsonObj->task,$gameSettings['game_url'],$jsonObj->taskLineBreaks);
                $name = trim((string)$jsonObj->LevelName);
                if ($name === '') $name = $prepared['heading'];
                $levelNumberName = TaskFormatter::escape($levelNumber . ($name === '' ? '' : '. '.$name));
                $header = "❗️ #АП $levelNumberName\n<b>$sectorsCount</b>\n$timeoutSend";
                foreach ((array)($level->Helps ?? []) as $hint) {
                    if (isset($hint->Number) && is_numeric($hint->RemainSeconds ?? null) && $hint->RemainSeconds > 0) {
                        $seconds = (int)$hint->RemainSeconds;
                        $header .= sprintf("\n💡 Подсказка №%d через %d мин %02d сек.",$hint->Number,intdiv($seconds,60),$seconds%60);
                        if (mb_strlen($header)>1500) break;
                    }
                }
                if ($jsonObj->hasAnswerBlockRule) {
                    $header .= "\n🔒 На уровне действует правило ограничения попыток.";
                }
                // При сбое второго сообщения повторяем только текст задания.
                $headerKey = hash('sha256', $numberGame . '/' . $chatId . '/' . $levelNumber);
                if (!$delivery->headerSent($headerKey)) {
                    if (!sendInChat($chatId, $header)) return true;
                    $delivery->confirmHeader($headerKey);
                }
                $task = TelegramSender::deliver($delivery,$chatId,"task/$levelNumber",'📜 <b>Задание:</b>',
                    $jsonObj->task,$gameSettings['game_url'],$gameSettings['revision'].'/'.$level->LevelId.'/'.$levelNumber,$prepared);
                if ($task === null) return true;
                $delivery->confirmTask($level->LevelId, (string)$levelNumber, $task, $hash, EtbDelivery::taskParts($prepared));
            } elseif ($hash !== null && !$delivery->sameSource($hash) && trim($source) !== '') {
                $prepared = TaskFormatter::format($source,$gameSettings['game_url'],$jsonObj->taskLineBreaks);
                $parts = EtbDelivery::taskParts($prepared);
                $changes = $delivery->changes($hash,$parts);
                if ($changes) {
                    $label = implode(', ', $changes);
                    $title = '📝 <b>Задание изменено · Уровень '.TaskFormatter::escape((string)$levelNumber).'</b>';
                    $context = $gameSettings['revision'].'/'.$level->LevelId.'/'.$levelNumber;
                    $task = TelegramSender::deliver($delivery,$chatId,"edit/$levelNumber",$title."\nИзменения — ".$label,
                        $source,$gameSettings['game_url'],$context,$prepared,$changes);
                    if ($task !== null) {
                        $delivery->confirmTask($level->LevelId,(string)$levelNumber,$task,$hash,$parts,$label);
                    }
                }
            }
            $jsonObj->messagesAdmin($delivery, $chatId, $gameSettings['game_url']);
            $jsonObj->jsonHelps($delivery, $chatId, $gameSettings['game_url']);
        }
        $elapsed = (hrtime(true) - $start) / 1e9;
        etbRecordStat($numberGame, $elapsed, $monitorDb);
        return true;
    } finally {
        $tickLock->release();
    }
}

// Сохраняем разовый запуск из CLI.
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $db = etbMonitorDb();
    if (!$db || !etbMonitorTick($db)) exit(1);
}
