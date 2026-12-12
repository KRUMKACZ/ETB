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

function etbUpgrade(string $path, string $username, string $password): void
{
    if (is_link($path) || (PHP_OS_FAMILY !== 'Windows' && (!is_writable($path) || !is_writable(dirname($path))))) {
        throw new RuntimeException('Проверьте права на файл учётных записей.');
    }
    $lock = fopen($path . '.lock', 'c');
    if (!$lock) {
        throw new RuntimeException('Нет файла блокировки.');
    }
    $temp = null;
    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Нет блокировки.');
        }
        $rows = file($path);
        if ($rows === false) {
            throw new RuntimeException('Нет файла учётных записей.');
        }
        foreach ($rows as $i => $line) {
            [$name, $value] = array_pad(explode(':', trim($line), 2), 2, '');
            if ($name !== $username) {
                continue;
            }
            if (etbIsHash($value) && etbVerify($value, $password)) {
                return;
            }
            if (!hash_equals($value, $password) || etbIsHash($value)) {
                continue;
            }
            $rows[$i] = $name . ':' . etbHash($password) . (str_ends_with($line, "\r\n") ? "\r\n" : "\n");
            $data = implode('', $rows);
            $temp = tempnam(dirname($path), '.etb-');
            if (!$temp || realpath(dirname($temp)) !== realpath(dirname($path))
                || file_put_contents($temp, $data) !== strlen($data) || !rename($temp, $path)) {
                throw new RuntimeException('Не удалось заменить файл учётных записей.');
            }
            $temp = null;
            return;
        }
        throw new RuntimeException('Запись была изменена.');
    } finally {
        if ($temp && is_file($temp)) {
            unlink($temp);
        }
        fclose($lock);
    }
}

function etbAuthenticate(string $path, string $username, string $password): bool
{
    if (!is_file($path) || $username === '' || $password === ''
        || strlen($username) > 256 || strlen($password) > 4096 || strpbrk($password, "\r\n\0") !== false) {
        return false;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        [$name, $value] = array_pad(explode(':', trim($line), 2), 2, '');
        if ($name !== $username || $value === '') {
            continue;
        }
        if (etbIsHash($value)) {
            return etbVerify($value, $password);
        }
        if (hash_equals($value, $password)) {
            etbUpgrade($path, $username, $password);
            return true;
        }
    }
    // Для неизвестных имён тоже выполняется дорогостоящая проверка.
    etbHash(substr($password, 0, 72));
    return false;
}

// Один счётчик на адрес клиента, включая новые браузерные сессии.
function etbAttempt(string $file, callable $verify, int $now): int
{
    $handle = fopen($file, 'c+');
    if (!$handle) {
        throw new RuntimeException('Нет файла счётчика.');
    }
    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Нет блокировки счётчика.');
        }
        $attempts = json_decode(stream_get_contents($handle), true);
        $attempts = array_values(array_filter(is_array($attempts) ? $attempts : [],
            static fn($at) => is_int($at) && $at > $now - 300));
        if (count($attempts) >= 5) {
            return 429;
        }
        $ok = $verify();
        $attempts[] = $now;
        $data = json_encode($ok ? [] : $attempts, JSON_THROW_ON_ERROR);
        rewind($handle);
        if (!ftruncate($handle, 0) || fwrite($handle, $data) !== strlen($data)) {
            throw new RuntimeException('Ошибка записи счётчика.');
        }
        return $ok ? 200 : 401;
    } finally {
        fclose($handle);
    }
}
