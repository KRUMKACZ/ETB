<?php
declare(strict_types=1);
require_once __DIR__ . '/panelDatabase.php';

function etbSettings(PDO $db): ?array
{
    $row = $db->query('SELECT engine_url,engine_login,game_number,initial_level,team_id,
        game_chat_id,staff_chat_id,revision,reset_pending,code_mode FROM settings WHERE id=1 AND revision>0')->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    $row['game_url'] = $row['engine_url'] . 'gameengines/encounter/play/' . $row['game_number'];
    $row['json_url'] = $row['game_url'] . '?json=1';
    return $row;
}

// Панель должна открываться до инициализации БД, личные команды тоже доступны.
function etbCurrentSettings(): ?array
{
    try {
        $store = new EtbDatabase();
        if (!@is_file($store->file)) return null;
        return etbSettings($store->connect(false, 500));
    } catch (Throwable) {
        return null;
    }
}

function etbEncounterKey(EtbDatabase $store, bool $create): string
{
    $path = dirname($store->file) . '/encounter.key';
    if (is_link($path)) throw new RuntimeException('Unexpected key link');
    if ($create && !file_exists($path)) {
        $key = random_bytes(32);
        $handle = fopen($path, 'xb');
        if (!$handle) throw new RuntimeException('Cannot create key');
        try {
            if ((PHP_OS_FAMILY !== 'Windows' && !chmod($path, 0600)) || fwrite($handle, $key) !== 32
                || !fflush($handle)) throw new RuntimeException('Cannot save key');
        } finally {
            fclose($handle);
        }
    }
    $key = is_file($path) ? file_get_contents($path) : false;
    if (!is_string($key) || strlen($key) !== 32) throw new RuntimeException('Missing key');
    return $key;
}

function etbEncounterPassword(EtbDatabase $store, PDO $db, array $row): string
{
    $stmt = $db->prepare('SELECT password_ciphertext FROM settings WHERE id=1 AND revision=?');
    $stmt->execute([$row['revision']]);
    $blob = $stmt->fetchColumn();
    if (!is_string($blob) || strlen($blob) <= 28) throw new RuntimeException('Missing password');
    $password = openssl_decrypt(substr($blob, 28), 'aes-256-gcm', etbEncounterKey($store, false),
        OPENSSL_RAW_DATA, substr($blob, 0, 12), substr($blob, 12, 16), $row['engine_url']."\n".$row['engine_login']);
    if ($password === false) throw new RuntimeException('Invalid key or password');
    return $password;
}

function etbSettingNumber(string $value, bool $signed = false): int
{
    if (!preg_match($signed ? '/^-?[0-9]{1,18}$/D' : '/^[0-9]{1,18}$/D', $value)
        || ($signed && !(int)$value)) throw new InvalidArgumentException('Invalid number');
    return (int)$value;
}

function etbSaveSettings(EtbDatabase $store, array $input, bool $import = false): void
{
    foreach (['login','password','serverGame','nomberGame','nomberLevel','idСhat','idСhatCore','teamId'] as $field) {
        if (!is_string($input[$field] ?? null) || strlen($input[$field]) > 2048
            || preg_match('/[\x00\r\n]/', $input[$field])) throw new InvalidArgumentException('Invalid field');
    }
    $login = trim($input['login']);
    $url = strtolower(trim($input['serverGame']));
    $game = etbSettingNumber($input['nomberGame']);
    $level = etbSettingNumber($input['nomberLevel']);
    $team = etbSettingNumber($input['teamId']);
    $chat = etbSettingNumber($input['idСhat'], true);
    $staff = etbSettingNumber($input['idСhatCore'], true);
    if (!$game || !$login || !preg_match('~^https://([a-z0-9.-]+)(?::443)?/?$~D', $url, $parts)
        || !filter_var($parts[1], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        throw new InvalidArgumentException('Invalid origin or account');
    }
    $url = 'https://' . $parts[1] . '/';
    $db = $store->connect();
    $db->exec('BEGIN IMMEDIATE');
    try {
        $old = etbSettings($db);
        if ($import && $old) throw new InvalidArgumentException('Already configured');
        $sameAccount = $old && $old['engine_url'] === $url && $old['engine_login'] === $login;
        $password = $input['password'];
        if ($password === '') {
            if (!$sameAccount) throw new InvalidArgumentException('Password required');
            $password = etbEncounterPassword($store, $db, $old);
        }
        $iv = random_bytes(12);
        $cipher = openssl_encrypt($password, 'aes-256-gcm', etbEncounterKey($store, true),
            OPENSSL_RAW_DATA, $iv, $tag, $url."\n".$login);
        if ($cipher === false) throw new RuntimeException('Encryption failed');
        $reset = !$import && (!$old || $old['reset_pending'] || $old['engine_url'] !== $url
            || (int)$old['game_number'] !== $game || (int)$old['initial_level'] !== $level);
        $stmt = $db->prepare('UPDATE settings SET engine_url=?,engine_login=?,game_number=?,initial_level=?,
            game_chat_id=?,staff_chat_id=?,team_id=?,password_ciphertext=CAST(? AS BLOB),
            revision=revision+1,reset_pending=?,updated_at=CURRENT_TIMESTAMP WHERE id=1');
        $stmt->execute([$url,$login,$game,$level,$chat,$staff,$team,$iv.$tag.$cipher,(int)$reset]);
        if ($stmt->rowCount() !== 1) throw new RuntimeException('Missing settings row');
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}

function etbImportSettings(EtbDatabase $store): void
{
    $path = dirname($store->file) . '/legacy-data.txt';
    if (is_link($path) || !is_file($path) || filesize($path) > 32768) throw new InvalidArgumentException();
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if (!$lines || count($lines) !== 9) throw new InvalidArgumentException();
    etbSaveSettings($store, [
        'login'=>$lines[0], 'password'=>$lines[1], 'serverGame'=>$lines[3],
        'idСhat'=>$lines[4], 'idСhatCore'=>$lines[5], 'nomberGame'=>$lines[7],
        'teamId'=>$lines[8], 'nomberLevel'=>'0',
    ], true);
}

function etbSetCodeMode(int $revision, string $mode): bool
{
    if (!in_array($mode, ['on','bonus','off'], true)) return false;
    try {
        $db = (new EtbDatabase())->connect();
        if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 7) return false;
        $q = $db->prepare('UPDATE settings SET code_mode=?,updated_at=CURRENT_TIMESTAMP
            WHERE id=1 AND revision=? AND revision>0');
        $q->execute([$mode,$revision]);
        return $q->rowCount() === 1;
    } catch (Throwable) {
        error_log('ETB: не удалось сохранить режим отправки кодов.');
        return false;
    }
}
