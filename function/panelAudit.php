<?php
require_once __DIR__ . '/panelDatabase.php';
const ETB_AUDIT_FILE = __DIR__ . '/../files/logFiles/auth_log.txt';

const ETB_LOGIN_RESULTS = [
    200 => 'Вход выполнен', 401 => 'Неверный логин или пароль', 403 => 'Форма устарела',
    429 => 'Лимит попыток', 503 => 'Ошибка сервера', 0 => 'Вход отклонён',
];

function etbAgent(string $agent, array $patterns): string
{
    foreach ($patterns as $pattern => $name) {
        if (stripos($agent, $pattern) !== false) {
            return $name;
        }
    }
    return '—';
}

function etbLogLogin(int $result, string $username = ''): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $country = $_SERVER['GEOIP_COUNTRY_CODE'] ?? '';
    $entry = [
        'date' => date('c'), 'result' => $result,
        'user' => $result === 200 ? preg_replace('/[\x00-\x1f\x7f|]/', '', substr($username, 0, 256)) : '',
        'ip' => filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '',
        'country' => preg_match('/^[A-Z]{2}$/D', $country) ? $country : '',
        'transport' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'HTTPS' : 'HTTP',
        'browser' => etbAgent($agent, ['Edg' => 'Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox',
            'FxiOS/' => 'Firefox', 'Chrome/' => 'Chrome', 'CriOS/' => 'Chrome', 'Safari/' => 'Safari']),
        'os' => etbAgent($agent, ['Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iPadOS',
            'Windows' => 'Windows', 'Macintosh' => 'macOS', 'Linux' => 'Linux']),
    ];
    try {
        $db = etbAuditConnection();
        if ($db) {
            etbAuditInsert($db, $entry);
            return;
        }
    } catch (Throwable $e) {
        error_log('ETB: SQLite недоступна, попытка входа направлена в файл.');
    }
    $path = ETB_AUDIT_FILE;
    // После очистки файла новые резервные события не совпадут с архивом.
    $entry['audit_id'] = bin2hex(random_bytes(16));
    $line = json_encode($entry, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) . "\n";
    if (@file_put_contents($path, $line, FILE_APPEND | LOCK_EX) !== strlen($line)) {
        error_log('ETB: журнал авторизации недоступен.');
    }
}

function etbReadLogin(string $line): ?array
{
    // Старые строки могут содержать пароль. Не возвращаем исходную строку даже при ошибке разбора.
    if (preg_match('/^(true|false)\s*\|\s*Date(?: and Time)?:\s*([0-9.\/: -]+)\|\s*Login:\s*([^|\r\n]*)/i', $line, $m)) {
        $ok = strtolower($m[1]) === 'true';
        return ['date' => trim($m[2]), 'result' => $ok ? 200 : 0, 'user' => $ok ? trim($m[3]) : ''];
    }
    $entry = json_decode($line, true);
    if (!is_int($entry['result'] ?? null) || !isset(ETB_LOGIN_RESULTS[$entry['result']])
        || !is_string($entry['date'] ?? null)) {
        return null;
    }
    return array_filter($entry, static fn($v) => is_string($v) || is_int($v));
}

// Два прохода позволяют не загружать весь журнал в память.
function etbFileAuditPage(string $file, string $filter, int $page): array
{
    $limit = 25;
    $counts = ['all' => 0, 'ok' => 0, 'bad' => 0];
    $rows = [];
    $handle = @fopen($file, 'rb');
    if (!$handle) {
        return [$counts, [], 1, 1, file_exists($file)];
    }
    try {
        $last = 0;
        while (($line = fgets($handle)) !== false) {
            $entry = etbReadLogin($line);
            if (!$entry) continue;
            $counts['all']++;
            $counts[$entry['result'] === 200 ? 'ok' : 'bad']++;
            $last = ftell($handle);
        }
        $pages = max(1, (int) ceil($counts[$filter] / $limit));
        $page = max(1, min($pages, $page));
        $end = $counts[$filter] - ($page - 1) * $limit;
        $index = 0;
        rewind($handle);
        while ($index < $end && ftell($handle) < $last && ($line = fgets($handle)) !== false) {
            $entry = etbReadLogin($line);
            if (!$entry || ($filter !== 'all' && ($entry['result'] === 200) !== ($filter === 'ok'))) continue;
            if (++$index > $end - $limit) $rows[] = $entry;
        }
        return [$counts, array_reverse($rows), $page, $pages, false];
    } finally {
        fclose($handle);
    }
}


// Не создаём базу при входе и не прерываем авторизацию из-за ошибки хранилища.
function etbAuditConnection(): ?PDO
{
    $store = new EtbDatabase();
    if (!@is_file($store->file)) return null;
    $db = $store->connect(false, 500);
    return (int)$db->query('PRAGMA user_version')->fetchColumn() >= 2 ? $db : null;
}

function etbAuditTime(string $date): ?string
{
    $zone = new DateTimeZone('UTC');
    foreach ([DATE_ATOM, 'd-m-Y H:i:s', 'd.m.Y H:i:s', 'Y-m-d H:i:s', 'd/m/Y H:i:s'] as $format) {
        $time = DateTimeImmutable::createFromFormat('!' . $format, $date);
        if ($time && $time->format($format) === $date) {
            return $time->setTimezone($zone)->format('Y-m-d H:i:s');
        }
    }
    return null;
}

function etbAuditInsert(PDO $db, array $entry, ?array &$occurrences = null, bool $verify = false): int
{
    $time = etbAuditTime($entry['date']);
    if (!$time) throw new InvalidArgumentException('Invalid audit date');
    $values = [$time, $entry['result']];
    foreach (['user','ip','country','browser','os','transport'] as $key) {
        $value = $entry[$key] ?? null;
        if ($key === 'user' && $entry['result'] !== 200) $value = null;
        $values[] = is_string($value) && $value !== '' ? $value : null;
    }
    $token = null;
    if ($occurrences !== null) {
        // Две одинаковые попытки за одну секунду остаются двумя записями.
        $hash = hash('sha256', serialize($values));
        $occurrences[$hash] = ($occurrences[$hash] ?? 0) + 1;
        $token = preg_match('/^[a-f0-9]{32}$/D', (string)($entry['audit_id'] ?? ''))
            ? $hash . ':' . $entry['audit_id'] : $hash . ':' . $occurrences[$hash];
    }
    if ($verify) {
        $stmt = $db->prepare('SELECT count(*) FROM auth_logs WHERE created_at IS ? AND result IS ?
            AND username IS ? AND ip IS ? AND country IS ? AND browser IS ? AND os IS ?
            AND transport IS ? AND import_key=?');
        $stmt->execute([...$values, $token]);
        return (int)$stmt->fetchColumn();
    }
    $stmt = $db->prepare('INSERT INTO auth_logs
        (created_at,result,username,ip,country,browser,os,transport,import_key)
        VALUES(?,?,?,?,?,?,?,?,?) ON CONFLICT(import_key) WHERE import_key IS NOT NULL DO NOTHING');
    $stmt->execute([...$values, $token]);
    return $stmt->rowCount();
}

function etbImportAudit(PDO $db, string $file = ETB_AUDIT_FILE): array
{
    $stats = ['added' => 0, 'duplicate' => 0, 'invalid' => 0];
    if (!file_exists($file)) return $stats;
    $handle = fopen($file, 'rb');
    if (!$handle) throw new RuntimeException('Cannot open audit file');
    try {
        if (!flock($handle, LOCK_SH | LOCK_NB)) throw new RuntimeException('Audit file busy');
        $db->beginTransaction();
        $seen = [];
        while (($line = fgets($handle)) !== false) {
            if (trim($line) === '' || ($file === ETB_AUDIT_FILE && preg_match('/^(true|false)\s*\|/i', $line))) continue;
            $entry = etbReadLogin($line);
            if (!$entry || str_contains($entry['date'], "\0") || !etbAuditTime($entry['date'])) {
                ++$stats['invalid'];
                continue;
            }
            ++$stats[etbAuditInsert($db, $entry, $seen) ? 'added' : 'duplicate'];
        }
        if (!feof($handle)) throw new RuntimeException('Cannot read audit file');
        $db->commit();
        return $stats;
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        fclose($handle);
    }
}

function etbAuditPage(string $file, string $filter, int $page): array
{
    try {
        $db = etbAuditConnection();
        if ($db) {
            $db->beginTransaction();
            $totals = $db->query('SELECT count(*), count(CASE WHEN result=200 THEN 1 END) FROM auth_logs')
                ->fetch(PDO::FETCH_NUM);
            $counts = ['all' => $totals[0], 'ok' => $totals[1], 'bad' => $totals[0] - $totals[1]];
            $pages = max(1, (int)ceil($counts[$filter] / 25));
            $page = max(1, min($pages, $page));
            $where = ['all' => '', 'ok' => 'WHERE result=200', 'bad' => 'WHERE result<>200'][$filter];
            $rows = $db->query("SELECT created_at, result, username AS user, ip, country, browser, os, transport
                FROM auth_logs $where ORDER BY created_at DESC, id DESC LIMIT 25 OFFSET " . (($page - 1) * 25))
                ->fetchAll(PDO::FETCH_ASSOC);
            $db->commit();
            foreach ($rows as &$row) {
                $row['date'] = (new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC')))
                    ->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('d.m.Y H:i:s');
                $row['result'] = (int)$row['result'];
            }
            return [$counts, $rows, $page, $pages, false, 'SQLite'];
        }
    } catch (Throwable $e) {
        error_log('ETB: не удалось прочитать журнал SQLite.');
    }
    return [...etbFileAuditPage($file, $filter, $page), 'Файл'];
}


// Удаляется только штатный файл. При любой ошибке сверки оставляем его на месте.
function etbCleanAudit(EtbDatabase $store): bool
{
    $file = ETB_AUDIT_FILE;
    if (!is_file($file) || is_link($file)) return false;
    $before = hash_file('sha256', $file);
    $db = $store->connect();
    $stats = etbImportAudit($db);
    if ($stats['invalid'] || !$before) return false;
    $backup = $store->backup();
    $copy = new PDO('sqlite:' . $backup);
    $copy->exec('PRAGMA query_only=ON');
    $handle = fopen($file, 'rb');
    if (!$handle) return false;
    try {
        if (!flock($handle, LOCK_EX | LOCK_NB)) return false;
        $hash = hash_init('sha256');
        $seen = [];
        $verified = 0;
        while (($line = fgets($handle)) !== false) {
            hash_update($hash, $line);
            if (trim($line) === '' || ($file === ETB_AUDIT_FILE && preg_match('/^(true|false)\s*\|/i', $line))) continue;
            $entry = etbReadLogin($line);
            if (!$entry || etbAuditInsert($copy, $entry, $seen, true) !== 1) return false;
            ++$verified;
        }
        if (!feof($handle) || $verified !== $stats['added'] + $stats['duplicate']
            || hash_final($hash) !== $before || is_link($file)) return false;
        return unlink($file);
    } finally {
        fclose($handle);
    }
}
