<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../function/panelAuth.php';
set_error_handler(static function ($code, $message) {
    throw new RuntimeException($message);
});
$n = 0;
function checkAuth(bool $ok): void
{
    global $n;
    if (!$ok) {
        throw new RuntimeException('Check failed at line ' . debug_backtrace()[0]['line']);
    }
    ++$n;
}
$dir = sys_get_temp_dir().'/etb-auth-'.bin2hex(random_bytes(6));
putenv('ETB_DATA_DIR='.$dir);
$path = $dir.'/accounts';
$rate = hash('sha256','local');
try {
    $store = new EtbDatabase();
    $store->migrate(true);
    $db = $store->connect();
    $hash = etbHash('test-two');
    file_put_contents($path, "\xEF\xBB\xBFone:тест:123\r\ntwo:$hash\r\n");
    checkAuth(etbImportUsers($db,$path) === 2);
    checkAuth(!etbLoginUser('one','bad'));
    checkAuth(!etbLoginUser('two',$hash));
    checkAuth(!etbLoginUser('missing','test-two'));
    checkAuth(!etbLoginUser('one',"x\0x"));
    checkAuth(!etbLoginUser('one',''));
    $first = etbLoginUser('one','тест:123');
    $second = etbLoginUser('two','test-two');
    checkAuth(etbValidUser($db,$first) && etbValidUser($db,$second));
    checkAuth(etbIsHash($db->query('SELECT password_hash FROM admin WHERE id=1')->fetchColumn()));
    $add = ['action'=>'add','username'=>'three','password'=>'random-new-secret'];
    etbEditUser($db,$first,$add);
    foreach ([$add,['action'=>'delete','id'=>1],['action'=>'edit','id'=>2,'username'=>'one'],
              ['action'=>'add','username'=>'four','password'=>'short']] as $invalid) {
        try {
            etbEditUser($db,$first,$invalid);
            throw new LogicException('Invalid user operation accepted');
        } catch (InvalidArgumentException) {}
    }
    etbEditUser($db,$first,['action'=>'edit','id'=>2,'username'=>'new','password'=>'replacement-secret']);
    checkAuth(!etbValidUser($db,$second) && !etbLoginUser('two','test-two'));
    $second = etbLoginUser('new','replacement-secret');
    checkAuth(etbValidUser($db,$second));
    etbEditUser($db,$first,['action'=>'delete','id'=>2]);
    checkAuth(!etbValidUser($db,$second) && !etbLoginUser('two','test-two'));
    try {
        etbImportUsers($db,$path);
        throw new LogicException('Legacy reimport accepted');
    } catch (InvalidArgumentException) {}
    etbEditUser($db,$first,['action'=>'edit','id'=>1,'username'=>'renamed','password'=>'']);
    checkAuth(!etbValidUser($db,$first) && etbLoginUser('renamed','тест:123') !== null);
    for ($i = 0; $i < 5; $i++) {
        checkAuth(etbAttempt($rate, fn() => false, 100 + $i) === 401);
    }
    checkAuth(etbAttempt($rate, fn() => true, 105) === 429);
    checkAuth(etbAttempt($rate, fn() => true, 400) === 200);
    checkAuth((int)$db->query('SELECT count(*) FROM login_attempts')->fetchColumn() === 0);
    echo "Auth OK: $n\n";
} finally {
    unset($db);
    foreach (glob($dir.'/*',GLOB_ONLYDIR) as $sub) {
        foreach (glob($sub.'/*') as $file) unlink($file);
        rmdir($sub);
    }
    if (is_file($path)) unlink($path);
    rmdir($dir);
}
