<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../function/panelAuth.php';
umask(0077);
try {
    $action = $argv[1] ?? '';
    if (!(($action === 'import' && $argc === 2) || ($action === 'reset' && $argc === 3))) {
        throw new InvalidArgumentException("php bin/users.php reset LOGIN\nphp bin/users.php import");
    }
    if ($action === 'reset') $name = etbUsername($argv[2]);
    $store = new EtbDatabase();
    echo 'SQLite: ', $store->file, PHP_EOL;
    $store->migrate(!is_file($store->file));
    $db = $store->connect();
    if ($action === 'import') {
        echo 'Импортировано пользователей — ', etbImportUsers($db, etbCredentialPath()), PHP_EOL;
        exit;
    }
    $password = bin2hex(random_bytes(16));
    $hash = etbUserHash($password);
    $db->exec('BEGIN IMMEDIATE');
    try {
        $key = bin2hex(random_bytes(32));
        $q = $db->prepare('UPDATE admin SET password_hash=?,session_key=? WHERE username=?');
        $q->execute([$hash,$key,$name]);
        if ($q->rowCount() === 0) {
            if ($db->query('SELECT 1 FROM admin LIMIT 1')->fetchColumn()) {
                throw new InvalidArgumentException('Логин не найден. Укажите существующий логин.');
            }
            $db->prepare('INSERT INTO admin(username,password_hash,session_key) VALUES(?,?,?)')->execute([$name,$hash,$key]);
        }
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
    echo "Логин: $name\nНовый пароль: $password\nИзмените пароль в разделе «Система → Пользователи».\n";
} catch (Throwable $e) {
    fwrite(STDERR, ($e instanceof InvalidArgumentException ? $e->getMessage() :
        'Операция не выполнена. Проверьте конфигурацию PHP, права, миграции и файл импорта.') . PHP_EOL);
    exit(1);
}
