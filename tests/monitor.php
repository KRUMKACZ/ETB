<?php
if (PHP_SAPI !== 'cli') {
    return;
}
error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$source = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/etb-' . bin2hex(random_bytes(8));
mkdir($tmp, 0700);
putenv('ETB_DATA_DIR=' . $tmp . '/no-storage');
try {
    foreach (['script', 'config', 'classes', 'function', 'files/logFiles/taskLog', 'files/logFiles/gamesLog'] as $dir) {
        mkdir($tmp . '/' . $dir, 0700, true);
    }
    foreach (['function/panelMonitor.php', 'function/panelStatistics.php', 'function/panelDatabase.php', 'function/statistics.php',
        'config/db_config.example.php', 'function/panelGuard.php', 'script/main.php', 'classes/jsonParser.class.php', 'function/gameRules.php',
        'function/functionParser.php', 'function/statusGame.php', 'function/sectorsCount.php'] as $relative) {
        copy("$source/$relative", "$tmp/$relative");
    }
    foreach (['script/autorise.php', 'config/telegramConfig.php', 'config/brauserConfig.php',
        'function/requestToTelegram.php'] as $stub) {
        file_put_contents("$tmp/$stub", '<?php');
    }
    file_put_contents("$tmp/files/data.txt", "test\ntest\nmock\nmock\n-100\n-200\nmock\n123\n1");
    $active = ['Event' => 0, 'Level' => ['LevelId' => 33, 'Number' => '2', 'Name' => 'L',
        'Tasks' => [['TaskTextFormatted' => 'test-task']], 'Messages' => [['MessageId' => 1, 'MessageText' => 'test-author']],
        'Helps' => [['Number' => 1, 'HelpText' => 'test-hint']]]];
    $queue = [['Event' => 5], ['Event' => 19], $active, $active, $active, ['Event' => 4], ['Event' => 6], ['Event' => 17]];
    $sent = [];
    $failed = false;
    for ($tick = 0; $tick < 7; $tick++) {
        include "$tmp/script/main.php";
    }
    if ($queue || !$failed || count($sent) !== 6 || $sent[0] !== 'GAME START' || $sent[5] !== 'GAME END'
        || !str_contains($sent[2], 'test-task') || !str_contains($sent[3], 'test-author')
        || !str_contains($sent[4], 'test-hint')) {
        throw new RuntimeException('Unexpected delivery order');
    }
    echo "Monitor OK: 7 ticks, retry, transition, author, hint, end\n";
} finally {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
        $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($tmp);
}

function curl_get($url)
{
    global $queue;
    return json_encode(array_shift($queue));
}

function requestToTelegram($data, $type = 'sendMessage')
{
    global $sent, $failed;
    if (!$failed && str_contains($data['text'], 'test-task')) {
        $failed = true;
        return false;
    }
    $sent[] = $data['text'];
    return true;
}
