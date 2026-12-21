<?php
require_once __DIR__ . '/../bin/legacyImport.php';
require_once __DIR__ . '/../function/panelAudit.php';

function auditAssert(bool $ok): void
{
    if (!$ok) throw new RuntimeException('Unexpected audit result');
}

$dir = sys_get_temp_dir() . '/etb-audit-' . bin2hex(random_bytes(8));
putenv('ETB_DATA_DIR=' . $dir);
date_default_timezone_set('Europe/Warsaw');
$file = $dir . '/sample.txt';
try {
    $store = new EtbDatabase();
    auditAssert(etbAuditConnection() === null);
    $store->migrate(true);
    $db = etbAuditConnection();
    $legacy = "true | Date and Time: 12-12-2026 10:00:00 | Login: demo | Password: never-store\n";
    $json = '{"date":"2026-12-12T10:01:00+01:00","result":401,"user":"never-store","password":"never-store"}' . "\n";
    file_put_contents($file, $legacy . $json . $json . "bad line\n");
    auditAssert(etbImportAudit($db, $file) === ['added'=>3,'duplicate'=>0,'invalid'=>1]);
    file_put_contents($file, $json, FILE_APPEND);
    auditAssert(etbImportAudit($db, $file) === ['added'=>1,'duplicate'=>3,'invalid'=>1]);
    auditAssert(!str_contains(serialize($db->query('SELECT * FROM auth_logs')->fetchAll()), 'never-store'));
    auditAssert($db->query('SELECT min(created_at) FROM auth_logs')->fetchColumn() === '2026-12-12 09:00:00');
    for ($i=0; $i<26; ++$i) etbLogLogin(200, 'demo');
    etbLogLogin(429, 'never-store');
    [$counts,$rows,$page,$pages,,$source] = etbAuditPage('ok',99);
    auditAssert($source === 'SQLite' && $counts === ['all'=>31,'ok'=>27,'bad'=>4]);
    auditAssert($pages === 2 && $page === 2 && count($rows) === 2);
    auditAssert(count(etbAuditPage('bad',1)[1]) === 4);
    echo "SQLite audit OK\n";
} finally {
    unset($db);
    if (is_file($file)) unlink($file);
    foreach (glob($dir . '/*') as $sub) {
        foreach (glob($sub . '/*') as $item) unlink($item);
        rmdir($sub);
    }
    if (is_dir($dir)) rmdir($dir);
}
