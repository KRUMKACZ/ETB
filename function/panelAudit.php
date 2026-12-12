<?php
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
    $path = __DIR__ . '/../files/logFiles/auth_log.txt';
    $line = json_encode($entry, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) . "\n";
    if (@file_put_contents($path, $line, FILE_APPEND | LOCK_EX) !== strlen($line)) {
        error_log('ETB: журнал авторизации недоступен.');
    }
}

function etbReadLogin(string $line): ?array
{
    // Старые строки могут содержать пароль. Не возвращаем исходную строку даже при ошибке разбора.
    if (preg_match('/^(true|false)\s*\|\s*Date:\s*([0-9.\/: -]+)\|\s*Login:\s*([^|\r\n]*)/i', $line, $m)) {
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
function etbAuditPage(string $file, string $filter, int $page): array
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
