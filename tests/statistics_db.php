<?php
require_once __DIR__ . '/../function/panelStatistics.php';
$dir = sys_get_temp_dir() . '/etb-metrics-' . bin2hex(random_bytes(8));
putenv('ETB_DATA_DIR=' . $dir);
function checkStats(bool $ok): void {
    if (!$ok) throw new RuntimeException('Unexpected statistics');
}
try {
    $store = new EtbDatabase();
    $store->migrate(true);
    $db = etbStatsDb();
    mkdir("$dir/gamesLog");
    mkdir("$dir/timeGameLog");
    $path = "$dir/gamesLog/logGames_123.txt";
    $times = "$dir/timeGameLog/timeGameLog_123.txt";
    file_put_contents($path, "0.19\n0.2\n-0.1\n0.2\n1.5\nbad\n2\n");
    file_put_contents($times, "2024-01-01 01:00:00\n2024-01-01 01:02:05\n");
    $r = etbImportStatistics($db, $dir);
    checkStats($r === ['cycles'=>5,'marks'=>2,'rejected'=>2,'conflicts'=>0]);
    checkStats(etbImportStatistics($db, $dir)['cycles'] === 0);
    checkStats(etbMonitoringDuration(file($times, FILE_IGNORE_NEW_LINES)) === etbStatsDuration($db,'123'));
    checkStats(etbStatistics(etbStatsSeconds($db,'123')) == etbStatistics(new SplFileObject($path)));
    file_put_contents($path,"0.3\n", FILE_APPEND);
    checkStats(etbImportStatistics($db, $dir)['cycles'] === 1);
    etbRecordStat('123',0.121);
    etbRecordStat('123');
    checkStats(etbStatsDuration($db,'123') === null);
    checkStats(etbStatistics(etbStatsSeconds($db,'123'))['resultCount'] === 7);
    file_put_contents($path, "1\n");
    checkStats(etbImportStatistics($db, $dir)['conflicts'] === 1);
    $store->check();
    echo "SQLite statistics OK\n";
} finally {
    unset($db);
    foreach (glob($dir . '/*') as $sub) {
        foreach (glob($sub . '/*') as $file) unlink($file);
        rmdir($sub);
    }
    if (is_dir($dir)) rmdir($dir);
}
