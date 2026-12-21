<?php

function etbCredentialPath(): string
{
    return getenv('ETB_CREDENTIALS_FILE') ?: dirname(__DIR__) . '/arrays/credentials.txt';
}

function etbHash(string $password): string
{
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($password, PASSWORD_ARGON2ID, ['memory_cost' => 19456, 'time_cost' => 3, 'threads' => 1]);
    }
    if (strlen($password) > 72) {
        throw new RuntimeException('Для длинного пароля включите Argon2id.');
    }
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function etbVerify(string $stored, string $password): bool
{
    if ($password === '' || str_contains($password, "\0")) {
        return false;
    }
    if (str_starts_with($stored, '$2') && strlen($password) > 72) {
        return false;
    }
    return password_verify($password, $stored);
}

// Хеши хранятся в формате username:$argon2id$... или username:$2y$...
// Неизвестный/повреждённый хеш не должен приниматься как открытый пароль.
function etbIsHash(string $stored): bool
{
    return preg_match('/^\$(?:argon2|2[aby]\$)/', $stored) === 1;
}

// Резервируем попытку до проверки пароля, не удерживая блокировку на время хеширования.
function etbAttempt(string $client, callable $verify, int $now): int
{
    $db = (new EtbDatabase())->connect();
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 8) {
        $db->exec('CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT, client TEXT NOT NULL, attempted_at INTEGER NOT NULL)');
    }
    $db->exec('BEGIN IMMEDIATE');
    try {
        $db->prepare('DELETE FROM login_attempts WHERE attempted_at<=?')->execute([$now-300]);
        $q = $db->prepare('INSERT INTO login_attempts(client,attempted_at)
            SELECT ?,? WHERE (SELECT count(*) FROM login_attempts WHERE client=?)<5');
        $q->execute([$client,$now,$client]);
        $allowed = $q->rowCount() === 1;
        $ticket = $db->lastInsertId();
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
    if (!$allowed) return 429;
    try {
        $ok = $verify();
    } catch (Throwable $e) {
        $db->prepare('DELETE FROM login_attempts WHERE id=?')->execute([$ticket]);
        throw $e;
    }
    if (!$ok) return 401;
    $db->prepare('DELETE FROM login_attempts WHERE client=? AND id<=?')->execute([$client,$ticket]);
    return 200;
}

require_once __DIR__ . '/panelDatabase.php';

function etbLoginUser(string $username, string $password): ?array
{
    if ($username === '' || strlen($username) > 256 || $password === '' || strlen($password) > 4096
        || strpbrk($password, "\r\n\0") !== false) return null;
    $db = (new EtbDatabase())->connect();
    $q = $db->prepare('SELECT id,password_hash,session_key FROM admin WHERE username=?');
    $q->execute([$username]);
    $user = $q->fetch(PDO::FETCH_ASSOC);
    $q->closeCursor();
    if (!$user) {
        if (!$db->query('SELECT 1 FROM admin LIMIT 1')->fetchColumn()) throw new RuntimeException('No users');
        etbHash(substr($password, 0, 72));
        return null;
    }
    if (!etbVerify($user['password_hash'], $password)) return null;
    $q = $db->prepare('UPDATE admin SET last_login_at=CURRENT_TIMESTAMP WHERE id=? AND session_key=?');
    $q->execute([$user['id'], $user['session_key']]);
    if ($q->rowCount() !== 1) return null;
    return ['user_id'=>(int)$user['id'], 'session_key'=>$user['session_key']];
}

function etbValidUser(PDO $db, array $session): bool
{
    if (!is_int($session['user_id'] ?? null) || !is_string($session['session_key'] ?? null)) return false;
    $q = $db->prepare('SELECT session_key FROM admin WHERE id=?');
    $q->execute([$session['user_id']]);
    $key = $q->fetchColumn();
    return is_string($key) && hash_equals($key, $session['session_key']);
}

function etbUsername(string $name): string
{
    $name = trim($name);
    if ($name === '' || strlen($name) > 256 || !preg_match('/^[^\x00-\x1f\x7f:|]+$/uD', $name)) {
        throw new InvalidArgumentException('Проверьте логин. Символы «:» и «|» недопустимы.');
    }
    return $name;
}

function etbUserHash(string $password): string
{
    if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password) < 12 || trim($password) === ''
        || strlen($password) > (defined('PASSWORD_ARGON2ID') ? 4096 : 72) || strpbrk($password, "\0\r\n") !== false) {
        throw new InvalidArgumentException('Введите пароль от 12 символов. Для bcrypt предел составляет 72 байта.');
    }
    return etbHash($password);
}

function etbEditUser(PDO $db, array $session, array $input): void
{
    $action = $input['action'] ?? '';
    $id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT);
    $password = $input['password'] ?? '';
    if (!in_array($action, ['add','edit','delete'], true) || !is_string($password)
        || ($action !== 'add' && (!$id || $id < 1))) throw new InvalidArgumentException('Проверьте данные.');
    $name = $action === 'delete' ? '' : etbUsername(is_string($input['username'] ?? null) ? $input['username'] : '');
    $hash = $action === 'add' || ($action === 'edit' && $password !== '') ? etbUserHash($password) : null;
    $db->exec('BEGIN IMMEDIATE');
    try {
        if (!etbValidUser($db, $session)) throw new RuntimeException('Session expired');
        if ($action === 'delete') {
            if ($id === $session['user_id'] || (int)$db->query('SELECT count(*) FROM admin')->fetchColumn() <= 1) {
                throw new InvalidArgumentException('Нельзя удалить свою или последнюю учётную запись.');
            }
            $q = $db->prepare('DELETE FROM admin WHERE id=?');
            $q->execute([$id]);
        } else {
            $q = $db->prepare('SELECT id FROM admin WHERE username=?');
            $q->execute([$name]);
            $other = $q->fetchColumn();
            $q->closeCursor();
            if ($other !== false && ($action === 'add' || (int)$other !== $id)) {
                throw new InvalidArgumentException('Этот логин уже занят.');
            }
            $key = bin2hex(random_bytes(32));
            if ($action === 'add') {
                $q = $db->prepare('INSERT INTO admin(username,password_hash,session_key) VALUES(?,?,?)');
                $q->execute([$name,$hash,$key]);
            } else {
                $q = $db->prepare('UPDATE admin SET username=?,password_hash=COALESCE(?,password_hash),session_key=? WHERE id=?');
                $q->execute([$name,$hash,$key,$id]);
            }
        }
        if ($q->rowCount() !== 1) throw new InvalidArgumentException('Запись уже удалена. Обновите список.');
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}

// Только явный запуск из консоли. Вход через сайт никогда не читает старый файл.
function etbImportUsers(PDO $db, string $path): int
{
    if (PHP_SAPI !== 'cli' || !is_file($path) || !is_readable($path)) throw new RuntimeException('Missing file');
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) throw new InvalidArgumentException('Файл учётных записей пуст.');
    $db->exec('BEGIN IMMEDIATE');
    try {
        if ($db->query('SELECT 1 FROM admin LIMIT 1')->fetchColumn()) {
            throw new InvalidArgumentException('Импорт разрешён только в пустую таблицу пользователей.');
        }
        $q = $db->prepare('INSERT INTO admin(username,password_hash,session_key) VALUES(?,?,?)');
        foreach ($lines as $line) {
            [$name,$value] = array_pad(explode(':', trim($line), 2), 2, '');
            $name = etbUsername(preg_replace('/^\xEF\xBB\xBF/', '', $name));
            if ($value === '' || (etbIsHash($value) && !password_get_info($value)['algo'])) {
                throw new InvalidArgumentException('Проверьте формат учётных записей и поддержку хешей в PHP.');
            }
            $q->execute([$name,etbIsHash($value) ? $value : etbHash($value),bin2hex(random_bytes(32))]);
        }
        $db->exec('COMMIT');
        return count($lines);
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}
