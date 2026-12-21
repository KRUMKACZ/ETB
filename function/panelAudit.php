<?php
require_once __DIR__ . '/panelDatabase.php';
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
    } catch (Throwable) {
        // Отказ журнала не должен прерывать авторизацию.
    }
    error_log('ETB: не удалось записать попытку входа в SQLite.');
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

function etbAuditPage(string $filter, int $page): array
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
    return [['all'=>0,'ok'=>0,'bad'=>0], [], 1, 1, true, 'SQLite'];
}
