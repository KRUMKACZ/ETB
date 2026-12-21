<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../bin/legacyImport.php';
require_once __DIR__ . '/../function/panelSettings.php';
$dir = sys_get_temp_dir().'/etb-settings-'.bin2hex(random_bytes(6));
putenv('ETB_DATA_DIR='.$dir);
function checkSettings(bool $ok): void {
    if (!$ok) throw new LogicException('Settings failed at '.debug_backtrace()[0]['line']);
}
try {
    $store = new EtbDatabase();
    checkSettings(etbCurrentSettings() === null);
    // Обновление рабочей схемы 4 с проверкой сохранности существующих строк.
    $db = $store->connect(true);
    $db->exec('CREATE TABLE schema_migrations(version INTEGER PRIMARY KEY, name TEXT, checksum TEXT)');
    foreach (glob(__DIR__.'/../database/migrations/00[1-4]_*.sql') as $path) {
        $sql = str_replace("\r\n", "\n", file_get_contents($path));
        $db->exec($sql);
        $db->prepare('INSERT INTO schema_migrations VALUES(?,?,?)')->execute([(int)basename($path),basename($path),hash('sha256',$sql)]);
    }
    $db->exec("PRAGMA user_version=4; INSERT INTO games(domain,engine_game_id) VALUES('demo',731)");
    $store->migrate(false);
    $store->check();
    checkSettings($db->query('SELECT engine_game_id FROM games')->fetchColumn() === 731);
    checkSettings(count(glob($dir.'/backups/*.sqlite')) === 1);
    $legacy = "$dir/database/legacy-data.txt";
    file_put_contents($legacy, "test\r\n secret value \r\nignored\r\nhttps://demo.en.cx/\r\n-1001234567890\r\n-102\r\nignored\r\n731\r\n0\r\n");
    etbImportSettings($store);
    $row = etbCurrentSettings();
    checkSettings($row['json_url'] === 'https://demo.en.cx/gameengines/encounter/play/731?json=1');
    checkSettings((string)$row['game_chat_id'] === '-1001234567890' && !$row['reset_pending']);
    checkSettings(!isset($row['password_ciphertext']) && etbEncounterPassword($store,$db,$row) === ' secret value ');
    checkSettings(!str_contains($db->query('SELECT password_ciphertext FROM settings')->fetchColumn(), 'secret value'));
    $data = ['login'=>'test','password'=>'','serverGame'=>'https://demo.en.cx','nomberGame'=>'732',
        'nomberLevel'=>'3','teamId'=>'12','idСhat'=>'-500','idСhatCore'=>'-600'];
    etbSaveSettings($store,$data);
    $row = etbCurrentSettings();
    checkSettings($row['game_number'] === 732 && $row['initial_level'] === 3 && $row['reset_pending'] === 1);
    checkSettings(etbEncounterPassword($store,$db,$row) === ' secret value ');
    checkSettings($db->query('SELECT count(*) FROM settings')->fetchColumn() === 1);
    foreach ([null,['serverGame'=>'https://other.en.cx'],['login'=>'other'],['idСhat'=>'-'],['nomberGame'=>'0']] as $invalid) {
        try {
            if ($invalid === null) etbImportSettings($store);
            else etbSaveSettings($store,$invalid+$data);
            throw new LogicException('Invalid settings accepted');
        } catch (InvalidArgumentException) {}
        checkSettings(etbCurrentSettings() === $row);
    }
    file_put_contents("$dir/database/encounter.key", random_bytes(32));
    try {
        etbSaveSettings($store,$data);
        throw new LogicException('Invalid key accepted');
    } catch (RuntimeException) {}
    checkSettings(etbCurrentSettings() === $row);
    etbSaveSettings($store,['password'=>'replacement']+$data);
    checkSettings(etbEncounterPassword($store,$db,etbCurrentSettings()) === 'replacement');
    echo "SQLite settings OK\n";
} finally {
    unset($db);
    foreach (glob($dir.'/*') as $sub) {
        foreach (glob($sub.'/*') as $item) unlink($item);
        rmdir($sub);
    }
    if (is_dir($dir)) rmdir($dir);
}
