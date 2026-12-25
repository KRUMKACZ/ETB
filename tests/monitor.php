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
    foreach (['database/migrations','script', 'config', 'classes', 'function', 'files'] as $dir) {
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
    require_once "$tmp/script/main.php";
    $monitorDb = etbMonitorDb();
    if (etbDelayUs(250000,0) !== 1250000 || etbDelayUs(1700000,0) !== 100000
        || etbDelayUs(2000000,1) !== 3000000 || etbDelayUs(1,10) !== 15000000) {
        throw new RuntimeException('Unexpected polling delay');
    }
    for ($tick = 0; $tick < 7; $tick++) {
        etbMonitorTick($monitorDb);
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
    $one = EtbLease::acquire($monitorDb,'runner');
    if (!etbRunnerActive($db) || EtbLease::acquire($db,'runner')) throw new RuntimeException('Two workers');
    $db->exec("UPDATE process_locks SET expires_at=0 WHERE name='runner'");
    $two = EtbLease::acquire($db,'runner');
    $one->release();
    if (!$two || !etbRunnerActive($db)) throw new RuntimeException('Lost lease');
    $two->release();
    $held = EtbLease::acquire($db,'monitor');
    $queue = [$active];
    etbMonitorTick($monitorDb);
    if (!$queue) throw new RuntimeException('Concurrent tick');
    $held->release();
    $queue = [];
    foreach ([7,2,2,9] as $index=>$number) {
        $active['Level']['Number'] = $number;
        $active['Level']['LevelId'] = 100+$index;
        $queue[] = $active;
        etbMonitorTick($monitorDb);
    }
    $levels = $db->query('SELECT level_number FROM task_log ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    if ($levels !== ['2','7','2','9']) throw new RuntimeException('Incorrect level comparison');
    if ($db->query('SELECT count(*) FROM process_locks')->fetchColumn()) throw new RuntimeException('Stale lock');
    $db->exec('INSERT INTO monitor_pause VALUES(123)');
    $version = $db->query('PRAGMA data_version')->fetchColumn();
    $queue = [$active];
    etbMonitorTick($monitorDb);
    if (!$queue || $db->query('PRAGMA data_version')->fetchColumn() !== $version) throw new RuntimeException('Paused tick did work');
    $db->exec('DELETE FROM monitor_pause');
    $queue = [null];
    if (etbMonitorTick($monitorDb)) throw new RuntimeException('Missing response');
    $active['Level']['Number'] = 10;
    $queue = [$active];
    $duringGet = static fn() => $db->exec('INSERT INTO monitor_pause VALUES(123)');
    $before = count($sent);
    etbMonitorTick($monitorDb);
    $db->exec('DELETE FROM monitor_pause');
    $queue = [$active];
    $duringGet = static fn() => $db->exec('UPDATE settings SET revision=revision+1');
    etbMonitorTick($monitorDb);
    if (count($sent) !== $before) throw new RuntimeException('Stale response');
    $duringGet = null;
    $queue = [$active];
    if (!etbMonitorTick($monitorDb) || count($sent) === $before) throw new RuntimeException('Resume failed');
    // Правка текущего задания, без нового #АП и сброса выданных подсказок.
    $sent = $methods = [];
    $poll = static function (string $html) use (&$active,&$queue,$monitorDb) {
        $active['Level']['Tasks'] = [['TaskText'=>$html,'TaskTextFormatted'=>$html === '' ? '' : 'ignored']];
        $queue = [$active];
        etbMonitorTick($monitorDb);
    };
    $base = '<p>Станция</p><img src="/1.jpg"><a href="geo:53.596111,19.562222">Карта</a>';
    $poll($base);
    if ($methods !== ['sendMessage','sendPhoto','sendLocation'] || !str_contains($sent[0],'Задание изменено')) {
        throw new RuntimeException('Missing edited task');
    }
    $methods = [];
    $poll($base);
    $active['Level']['TimeoutSecondsRemain'] = 47;
    $poll("<br>\r\n".$base);
    if ($methods) throw new RuntimeException('Duplicate or markup-only edit');
    $copy = str_replace('Станция','Мост',$base);
    $poll($copy);
    if ($methods !== ['sendMessage'] || !str_contains(end($sent),'Мост')) throw new RuntimeException('Unchanged media repeated');
    $methods = [];
    $photo = str_replace('1.jpg','2.jpg',$copy);
    $failPhoto = true;
    $poll($photo);
    $poll($photo);
    $poll($photo);
    if ($methods !== ['sendMessage','sendPhoto','sendPhoto']) throw new RuntimeException('Photo retry');
    $methods = [];
    $map = str_replace('19.562222','19.574444',$photo);
    $poll($map);
    if ($methods !== ['sendMessage','sendLocation'] || $longitude !== '19.574444') throw new RuntimeException('Changed geo link');
    $methods = [];
    $poll($base);
    if ($methods !== ['sendMessage','sendPhoto','sendLocation']) throw new RuntimeException('Restored version');
    if ((int)$db->query('SELECT count(*) FROM task_log WHERE changes IS NOT NULL')->fetchColumn() !== 5) {
        throw new RuntimeException('Archive of edits');
    }
    $methods = [];
    $db->exec('UPDATE delivery_state SET task_hash=NULL,task_parts=NULL');
    $poll($base);
    $poll($base);
    if ($methods) throw new RuntimeException('Migration re-sent level');
    $active['Level']['Helps'][] = ['Number'=>2,'HelpText'=>'new-hint'];
    $active['Level']['Messages'][] = ['MessageId'=>2,'MessageText'=>'new-author'];
    $poll($base);
    if ($methods !== ['sendMessage','sendMessage'] || !str_contains(end($sent),'new-hint')) throw new RuntimeException('New events');
    $methods = [];
    $failPhoto = true;
    $poll($photo);
    $poll($base);
    $poll($base);
    if ($methods !== ['sendMessage','sendPhoto','sendMessage','sendPhoto']) throw new RuntimeException('Edit during retry');
    $methods = [];
    $failText = true;
    $poll($copy);
    $poll($copy);
    $poll($copy);
    if ($methods !== ['sendMessage','sendMessage']) throw new RuntimeException('Edited text retry');
    $methods = [];
    $poll('');
    $poll($copy);
    if ($methods) throw new RuntimeException('Empty snapshot changed task');
    unset($poll);
    echo "Monitor OK: locks, random level order, retry, transition, author, hint, end, edits\n";

} finally {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
        $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($tmp);
    unset($monitorDb,$delivery,$tickLock,$db,$one,$two,$held);
    foreach (glob($tmp.'-storage/*') as $sub) {
        foreach (glob($sub.'/*') as $file) unlink($file);
        rmdir($sub);
    }
    if (is_dir($tmp.'-storage')) rmdir($tmp.'-storage');
}

function curl_get($url)
{
    global $queue, $duringGet;
    if ($duringGet) $duringGet();
    return json_encode(array_shift($queue));
}

function requestToTelegram($data, $type = 'sendMessage')
{
    global $sent, $failed, $methods, $failPhoto, $longitude, $failText;
    $methods[] = $type;
    if ($type === 'sendLocation') $longitude = (string)$data['longitude'];
    if ($type === 'sendPhoto' && $failPhoto) {
        $failPhoto = false;
        return false;
    }
    if (!isset($data['text'])) return true;
    if ($failText) {
        $failText = false;
        return false;
    }
    if (!$failed && str_contains($data['text'], 'test-task')) {
        $failed = true;
        return false;
    }
    $sent[] = $data['text'];
    return true;
}
