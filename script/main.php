<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelMonitor.php';
if (PHP_SAPI !== 'cli' && !defined('ETB_BROWSER_TICK')) {
    http_response_code(405);
    return;
}
if (PHP_SAPI === 'cli') set_time_limit(0);
    $start = hrtime(true);

    ///////////////////////////////////////////////////////////////////////////
    // Подключаем функции, классы и файлы с настройками
    require_once __DIR__ . '/autorise.php';
    require_once __DIR__ . '/../config/telegramConfig.php';
    require_once __DIR__ . '/../config/brauserConfig.php';

    require_once __DIR__ . '/../function/functionParser.php';
    require_once __DIR__ . '/../function/requestToTelegram.php';
    require_once __DIR__ . '/../function/sectorsCount.php';
    require_once __DIR__ . '/../function/statusGame.php';
require_once __DIR__ . '/../classes/jsonParser.class.php';

// Панель и фоновый процесс не должны обрабатывать один снимок одновременно.
$files = __DIR__ . '/../files/';
if (!is_dir($files)) {
    throw new RuntimeException('Каталог состояния недоступен.');
}
$tickLock = fopen($files . 'monitor.lock', 'c');
if (!$tickLock) throw new RuntimeException('Нет доступа к блокировке мониторинга.');
if (!flock($tickLock, LOCK_EX | LOCK_NB)) {
    fclose($tickLock);
    return;
}
try {
    $monitorDb = etbMonitorDb();
    $gameSettings = $monitorDb ? etbSettings($monitorDb) : null;
    if (!$gameSettings) {
        echo 'Обновите схему SQLite и сохраните настройки игры.';
        return;
    }
    $monitorGame = $numberGame = (string)$gameSettings['game_number'];
    if (etbPaused($monitorDb, $monitorGame)) return;
    if (PHP_SAPI !== 'cli' && etbRunnerActive()) return;
    etbPrepareGame($monitorDb, $gameSettings, $files);
    $jsonObj = new jsonParser($gameSettings['json_url']);
    if ((etbSettings($monitorDb)['revision'] ?? null) !== $gameSettings['revision']) return;
    $jsonObj->jsonDecode();
    $state = $jsonObj->Event;
    $chatId = (string)$gameSettings['game_chat_id'];
    if (!is_int($state) || !$chatId || !$numberGame) {
        echo 'Нет корректного ответа Encounter или настроек игры.';
        return;
    }
    $statusPath = $files . 'statusGameEvent.txt';
    $previous = is_file($statusPath) ? (int) file_get_contents($statusPath) : null;
    $event = $state === 0 ? 'Игра в активном состоянии' : statusGame($state);
    if ($monitorDb && $monitorGame === (string)$numberGame && $monitorGame !== '') {
        try {
            $activeLevel = $state === 0 ? ($jsonObj->json->Level ?? null) : null;
            etbMonitorSnapshot($monitorDb, $monitorGame, [
                'state'=>$state, 'event'=>strip_tags((string)$event),
                'level'=>$activeLevel->Number ?? null, 'title'=>$activeLevel->Name ?? null,
                'timeout'=>$activeLevel ? ($jsonObj->timeout ?? null) : null,
                'remaining'=>$activeLevel->SectorsLeftToClose ?? null,
                'required'=>$activeLevel->RequiredSectorsCount ?? null,
                'latency'=>round((hrtime(true)-$start)/1e6)
            ], PHP_SAPI === 'cli' ? 'runner' : 'browser');
        } catch (Throwable $e) {
            error_log('ETB: не удалось обновить состояние мониторинга.');
        }
    }
    if (etbFinished($state)) {
        if (!etbFinished($previous) && sendInChat($chatId, 'GAME END')) {
            file_put_contents($statusPath, (string) $state, LOCK_EX);
        }
    } elseif ($state === 5) {
        if ($previous !== 5) {
            file_put_contents($statusPath, '5', LOCK_EX);
        }
    } elseif ($state === 0) {
        $level = $jsonObj->json->Level ?? null;
        if (!isset($level->LevelId, $level->Number) || $level->Number === ''
            || !empty($level->IsPassed) || !empty($level->Dismissed)) {
            echo 'Ожидание актуального уровня.';
            return;
        }
        if ($previous !== 0 && ((!etbFinished($previous) && $previous !== 5)
            || sendInChat($chatId, 'GAME START'))) {
            file_put_contents($statusPath, '0', LOCK_EX);
        }
        $levelNumber = $jsonObj->LevelNumber;
        $sectorsCount = '—';
        $levelNumberName = htmlspecialchars($levelNumber . '. ' . $jsonObj->LevelName, ENT_QUOTES, 'UTF-8');
        $timeoutSend = $jsonObj->timeout > 0
            ? '⏱ Автопереход через ' . round($jsonObj->timeout / 60, 2) . ' мин.'
            : 'Нет автоперехода';
        if (is_array($level->Sectors ?? null) && isset($level->RequiredSectorsCount, $level->SectorsLeftToClose)) {
            $sectorsCount = sectorsCount($jsonObj->json);
        }
        $levelPath = $files . 'level.txt';
        $hintPath = $files . 'hints.txt';
        $messagePath = $files . 'messageId.txt';
        $lastLevel = is_file($levelPath) ? trim(file_get_contents($levelPath)) : '';
        if ((string) $levelNumber !== $lastLevel) {
            if (!is_string($jsonObj->task)) {
                echo 'Ожидание текста задания.';
                return;
            }
            $jsonObj->formatText($jsonObj->task);
            $header = "❗️ #АП $levelNumberName\n<b>$sectorsCount</b>\n$timeoutSend";
            if ($jsonObj->hasAnswerBlockRule) {
                $header .= "\n🔒 На уровне действует правило ограничения попыток.";
            }
            $task = $jsonObj->formatText;
            // При сбое второго сообщения повторяем только текст задания.
            $headerPath = $files . 'pendingHeader.txt';
            $headerKey = hash('sha256', $numberGame . '/' . $chatId . '/' . $level->LevelId . '/' . $levelNumber);
            if (!is_file($headerPath) || file_get_contents($headerPath) !== $headerKey) {
                if (!sendInChat($chatId, $header)
                    || file_put_contents($headerPath, $headerKey, LOCK_EX) === false) {
                    return;
                }
            }
            if (!sendInChat($chatId, "📜 <b>Задание:</b>\n$task")) {
                return;
            }
            if (file_put_contents($hintPath, '0', LOCK_EX) === false
                || file_put_contents($levelPath, (string) $levelNumber, LOCK_EX) === false) {
                return;
            }
            file_put_contents($headerPath, '', LOCK_EX);
            if ($jsonObj->countURLimage > 1) {
                foreach (array_slice($jsonObj->urlImage[1], 0, 5) as $imageUrl) {
                    sendPhotoInChat($chatId, $imageUrl);
                }
            }
            if (!empty($jsonObj->coordinates[0])) {
                sendInChatCoordinates($chatId, $jsonObj->coordinates);
                sendInChatMarkDown($chatId, $jsonObj->coordinates[0]);
            }
            file_put_contents($files . 'issueLevels.txt', date('Y-m-d H:i:s') . " Выдача задания: уровень $levelNumber\n", FILE_APPEND | LOCK_EX);
            file_put_contents($files . "logFiles/taskLog/game_$numberGame.txt", "Уровень $levelNumber\n📜 Задание: $task\n", FILE_APPEND | LOCK_EX);
        }
        $jsonObj->messagesAdmin($messagePath, $chatId);
        $jsonObj->jsonHelps($hintPath, $chatId);
    }
    $elapsed = (hrtime(true) - $start) / 1e9;
    etbRecordStat((string)$numberGame, $elapsed);
} finally {
    fclose($tickLock);
}
