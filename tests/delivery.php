<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../function/panelMonitor.php';
function verifyDelivery(bool $value): void
{
    if (!$value) throw new LogicException('Delivery failed at '.debug_backtrace()[0]['line']);
}
$dir = sys_get_temp_dir().'/etb-progress-'.bin2hex(random_bytes(6));
putenv('ETB_DATA_DIR='.$dir);
try {
    $store = new EtbDatabase();
    $db = $store->connect(true);
    $db->exec('CREATE TABLE schema_migrations(version INTEGER PRIMARY KEY,name TEXT,checksum TEXT)');
    foreach (glob(__DIR__.'/../database/migrations/00[1-6]_*.sql') as $path) {
        $sql = str_replace("\r\n","\n",file_get_contents($path));
        $db->exec($sql);
        $db->prepare('INSERT INTO schema_migrations VALUES(?,?,?)')->execute([(int)basename($path),basename($path),hash('sha256',$sql)]);
    }
    $db->exec("PRAGMA user_version=6; UPDATE settings SET engine_url='https://demo.invalid/',game_number=123,revision=1");
    $old = "$dir/database/legacy-state";
    mkdir($old);
    $key = hash('sha256','header');
    foreach (['level'=>2,'hints'=>1,'messageId'=>11,'pendingHeader'=>$key,'config'=>'bonus','statusGameEvent'=>5] as $file=>$value) {
        file_put_contents("$old/$file.txt", $value."\r\n");
    }
    $store->migrate(false);
    $store->check();
    $settings = etbSettings($db);
    verifyDelivery($settings['code_mode'] === 'bonus');
    require_once __DIR__.'/../function/telegramUpdates.php';
    verifyDelivery(!etbClaimCode($db,32,-1,1,'on'));
    verifyDelivery(!etbClaimCode($db,32,-1,2,'bonus'));
    verifyDelivery(etbClaimCode($db,32,-1,1,'bonus'));
    verifyDelivery(!etbClaimCode($store->connect(),32,-1,1,'bonus'));
    etbFinishCode($db,32);
    verifyDelivery($db->query('SELECT status FROM telegram_updates WHERE update_id=32')->fetchColumn()==='processed');
    verifyDelivery(!etbClaimCode($db,32,-1,1,'bonus') && etbClaimCode($db,33,-1,1,'bonus'));
    $progress = etbPrepareGame($db,$settings);
    verifyDelivery(!$progress->needsTask('2') && $progress->event() === 5 && $progress->headerSent($key));
    verifyDelivery($progress->sent('hint',1) && $progress->sent('message',11) && !$progress->sent('message',12));
    verifyDelivery($progress->needsTask('1') && $progress->needsTask('9'));
    $progress->confirmTask(33,'1','demo','hash',['html'=>'demo']);
    verifyDelivery(!$progress->needsTask('1') && $progress->needsTask('7'));
    $progress->confirm('message',12);
    $progress->confirm('hint',2);
    verifyDelivery(etbSetCodeMode(1,'off') && !etbSetCodeMode(2,'bonus'));
    $store->migrate(false);
    $progress = etbPrepareGame($db,etbSettings($db));
    verifyDelivery(!$progress->sent('hint',1) && $progress->sent('hint',2) && $progress->sent('message',12));
    verifyDelivery(!$progress->headerSent($key) && etbSettings($db)['code_mode']==='off');
    verifyDelivery($db->query('SELECT task FROM task_log')->fetchColumn()==='demo');
    $db->exec('UPDATE settings SET revision=2,game_number=124,reset_pending=1');
    try {
        $progress->confirmTask(34,'3','stale','hash2',['html'=>'stale']);
        throw new LogicException('Stale game accepted');
    } catch (RuntimeException) {}
    $progress = etbPrepareGame($db,etbSettings($db));
    verifyDelivery(!$progress->sameSource('hash'));
    verifyDelivery(!$progress->sent('message',12) && !$progress->sent('hint',2) && $progress->event()===null);
    verifyDelivery($db->query('SELECT count(*) FROM task_log')->fetchColumn()===1);
    echo "SQLite delivery OK\n";
} finally {
    unset($progress,$db);
    if (is_dir($dir)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($dir);
    }
}
