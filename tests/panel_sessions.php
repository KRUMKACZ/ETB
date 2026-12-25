<?php
require_once __DIR__ . '/../function/panelSessionStore.php';

function sessionCheck(bool $ok): void
{
    if (!$ok) throw new RuntimeException('Session check failed at ' . debug_backtrace()[0]['line']);
}

$root = sys_get_temp_dir() . '/etb-panel-' . bin2hex(random_bytes(6));
putenv('ETB_DATA_DIR=' . $root);
try {
    $store = new EtbDatabase();
    // Воспроизводим переход со схемы 8, включая обе последующие миграции.
    $db = $store->connect(true);
    $db->exec('CREATE TABLE schema_migrations(version INTEGER PRIMARY KEY,name TEXT,checksum TEXT)');
    foreach (glob(__DIR__.'/../database/migrations/00[1-8]_*.sql') as $path) {
        $sql = str_replace("\r\n","\n",file_get_contents($path));
        $db->exec($sql);
        $db->prepare('INSERT INTO schema_migrations VALUES(?,?,?)')->execute([(int)basename($path),basename($path),hash('sha256',$sql)]);
    }
    $db->exec("PRAGMA user_version=8; UPDATE delivery_state SET level_number='17' WHERE id=1");
    $store->migrate(false);
    $store->check();
    $copies = glob($root . '/backups/*.sqlite');
    sessionCheck(count($copies) === 1);
    $backup = new PDO('sqlite:' . $copies[0]);
    sessionCheck((int)$backup->query('PRAGMA user_version')->fetchColumn() === 8);
    sessionCheck((int)$db->query('SELECT level_number FROM delivery_state WHERE id=1')->fetchColumn() === 17);
    $session = new EtbPanelSessions($db);
    $id = bin2hex(random_bytes(16));
    $data = "binary\0payload";
    sessionCheck(!$session->validateId($id) && $session->read($id) === '');
    sessionCheck($session->write($id, $data) && $session->validateId($id));
    sessionCheck($db->query('SELECT id_hash FROM panel_sessions')->fetchColumn() === hash('sha256', $id));
    sessionCheck($session->read($id) === $data);
    $other = new EtbPanelSessions($store->connect());
    sessionCheck($other->read($id) === $data);
    sessionCheck($session->write($id, 'changed'));
    sessionCheck($other->write($id, 'stale') && $session->read($id) === 'changed');
    sessionCheck($session->destroy($id));
    sessionCheck($other->write($id, 'late') && !$session->validateId($id));
    $session->read($id);
    sessionCheck($session->write($id, $data));
    $db->exec('UPDATE panel_sessions SET expires_at=0');
    sessionCheck($session->updateTimestamp($id, $data) && !$session->validateId($id));
    sessionCheck($session->read($id) === '' && $session->gc(7200) === 1);
    echo "SQLite panel sessions OK\n";
} finally {
    unset($backup, $other, $session, $db);
    foreach (glob($root . '/*') as $dir) {
        foreach (glob($dir . '/*') as $path) unlink($path);
        rmdir($dir);
    }
    if (is_dir($root)) rmdir($root);
}
