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
putenv('ETB_DATA_DIR=' . $tmp . '-storage');
try {
    foreach (['database/migrations','script', 'config', 'classes', 'function', 'files/logFiles/gamesLog'] as $dir) {
        mkdir($tmp . '/' . $dir, 0700, true);
    }
    foreach (['function/panelLocks.php','function/panelDelivery.php','function/panelSettings.php','function/panelMonitor.php', 'function/panelStatistics.php', 'function/panelDatabase.php', 'function/statistics.php',
        'config/db_config.example.php', 'function/panelGuard.php', 'script/main.php', 'classes/jsonParser.class.php',
        'classes/TelegramSender.php','classes/CoordinateParser.php','classes/TaskFormatter.php', 'function/gameRules.php',
        'function/functionParser.php', 'function/statusGame.php', 'function/sectorsCount.php'] as $relative) {
        copy("$source/$relative", "$tmp/$relative");
    }
    foreach (['script/autorise.php', 'config/telegramConfig.php', 'config/brauserConfig.php',
        'function/requestToTelegram.php'] as $stub) {
        file_put_contents("$tmp/$stub", '<?php');
    }
    foreach (glob("$source/database/migrations/*.sql") as $file) copy($file, "$tmp/database/migrations/".basename($file));
    require_once "$tmp/function/panelSettings.php";
    $store = new EtbDatabase();
    $store->migrate(true);
    etbSaveSettings($store, ['login'=>'test','password'=>'demo','serverGame'=>'https://demo.invalid/',
        'nomberGame'=>'123','nomberLevel'=>'0','idСhat'=>'-100','idСhatCore'=>'-200','teamId'=>'1']);
    $active = ['Event' => 0, 'Level' => ['LevelId' => 33, 'Number' => '2', 'Name' => '',
        'Tasks' => [['TaskTextFormatted' => '<h2>Фотохота</h2>test-task']], 'Messages' => [['MessageId' => 1, 'MessageText' => 'test-author']],
        'Helps' => [['Number' => 1, 'HelpText' => 'test-hint']]]];
    $queue = [['Event' => 5], ['Event' => 19], $active, $active, $active, ['Event' => 4], ['Event' => 6], ['Event' => 17]];
    $sent = [];
    $failed = false;
    for ($tick = 0; $tick < 7; $tick++) {
        include "$tmp/script/main.php";
    }
    if ($queue || !$failed || count($sent) !== 6 || $sent[0] !== 'GAME START' || $sent[5] !== 'GAME END'
        || !str_contains($sent[1], '#АП 2. Фотохота') || !str_contains($sent[2], 'test-task') || !str_contains($sent[3], 'test-author')
        || !str_contains($sent[4], 'test-hint')) {
        throw new RuntimeException('Unexpected delivery order');
    }
    if (glob("$tmp/files/*.txt") || $monitorDb->query('SELECT count(*) FROM task_log')->fetchColumn() !== 1) {
        throw new RuntimeException('Unexpected file or duplicate task');
    }
    require_once $source.'/function/panelRecords.php';
    $db = $store->connect();
    $oldFiles = "$tmp/files/";
    foreach (['monitor.lock','cookies.txt','keep.txt'] as $name) file_put_contents($oldFiles.$name,'fixture');
    $busy = fopen($oldFiles.'monitor.lock','r');
    flock($busy,LOCK_EX);
    if (etbObsoleteFiles(false,true,$oldFiles) !== 0) throw new RuntimeException('Premature cleanup');
    fclose($busy);
    if (etbObsoleteFiles(true,true,$oldFiles) !== 2 || !is_file($oldFiles.'keep.txt')) throw new RuntimeException('Cleanup failed');
    $one = EtbLease::acquire($monitorDb,'runner');
    if (!etbRunnerActive($db) || EtbLease::acquire($db,'runner')) throw new RuntimeException('Two workers');
    $db->exec("UPDATE process_locks SET expires_at=0 WHERE name='runner'");
    $two = EtbLease::acquire($db,'runner');
    $one->release();
    if (!$two || !etbRunnerActive($db)) throw new RuntimeException('Lost lease');
    $two->release();
    $held = EtbLease::acquire($db,'monitor');
    $queue = [$active];
    include "$tmp/script/main.php";
    if (!$queue) throw new RuntimeException('Concurrent tick');
    $held->release();
    $queue = [];
    foreach ([7,2,2,9] as $index=>$number) {
        $active['Level']['Number'] = $number;
        $active['Level']['LevelId'] = 100+$index;
        $queue[] = $active;
        include "$tmp/script/main.php";
    }
    $levels = $db->query('SELECT level_number FROM task_log ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    if ($levels !== ['2','7','2','9']) throw new RuntimeException('Incorrect level comparison');
    if ($db->query('SELECT count(*) FROM process_locks')->fetchColumn()) throw new RuntimeException('Stale lock');
    echo "Monitor OK: locks, random level order, retry, transition, author, hint, end\n";

} finally {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
        $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($tmp);
    unset($monitorDb,$delivery,$tickLock);
    foreach (glob($tmp.'-storage/*') as $sub) {
        foreach (glob($sub.'/*') as $file) unlink($file);
        rmdir($sub);
    }
    if (is_dir($tmp.'-storage')) rmdir($tmp.'-storage');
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
