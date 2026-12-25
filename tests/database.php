<?php
require_once __DIR__ . '/../function/panelDatabase.php';
$dir = sys_get_temp_dir() . '/etb-' . bin2hex(random_bytes(8));
putenv('ETB_DATA_DIR=' . $dir);
function verifyDb(bool $ok): void {
    if (!$ok) throw new RuntimeException('Unexpected database state');
}
try {
    $store = new EtbDatabase();
    $store->migrate(true);
    $db = $store->connect();
    verifyDb($db->query('PRAGMA foreign_keys')->fetchColumn() == 1);
    $db->exec("INSERT INTO games(domain,engine_game_id) VALUES('test',1);
               INSERT INTO game_sessions(game_id) VALUES(1);
               INSERT INTO events(game_id,kind,event_key) VALUES(1,'hint','h1')");
    foreach (["INSERT INTO game_sessions(game_id) VALUES(1)",
              "INSERT INTO hints(level_id,engine_hint_id,kind) VALUES(42,'1','test')",
              "INSERT INTO events(game_id,kind,event_key) VALUES(1,'hint','h1')"] as $sql) {
        try {
            $db->exec($sql);
            throw new RuntimeException('Missing constraint');
        } catch (PDOException $e) {
            verifyDb($e->getCode() === '23000');
        }
    }
    $store->migrate(true);
    $store->check();
    $copy = new PDO('sqlite:' . $store->backup());
    verifyDb($copy->query('SELECT count(*) FROM events')->fetchColumn() == 1);
    $db->exec("UPDATE schema_migrations SET checksum='changed'");
    try {
        $store->migrate(false);
        throw new LogicException('Checksum ignored');
    } catch (RuntimeException $e) {
        verifyDb($e->getMessage() === 'Migration mismatch');
    }
    echo "SQLite database OK\n";
} finally {
    unset($e, $copy, $db);
    foreach (glob($dir . '/*') as $sub) {
        foreach (glob($sub . '/*') as $file) unlink($file);
        rmdir($sub);
    }
    if (is_dir($dir)) rmdir($dir);
}
