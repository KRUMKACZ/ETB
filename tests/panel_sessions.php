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
    $store->migrate(true);
    $db = $store->connect();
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
    unset($other, $session, $db);
    foreach (glob($root . '/*') as $dir) {
        foreach (glob($dir . '/*') as $path) unlink($path);
        rmdir($dir);
    }
    if (is_dir($root)) rmdir($root);
}
