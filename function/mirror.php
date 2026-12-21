<?php

function mirrorHost(string $url): string
{
    $parts = parse_url($url);
    if (!filter_var($url, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
        || isset($parts['user']) || isset($parts['pass']) || ($parts['port'] ?? 443) !== 443
        || !preg_match('/^[a-z0-9.-]+$/iD', $parts['host'] ?? '')) {
        throw new RuntimeException('Проверьте HTTPS-адрес сервера игры.');
    }
    return strtolower($parts['host']);
}

// cURL разрешает относительный Location относительно фактического URL запроса.
// Следующий GET выполняется только после проверки адреса. Повторного входа нет.
function mirrorPage(string $base, string $url, callable $get): array
{
    $host = mirrorHost($base);
    $seen = [];
    for ($i = 0; $i <= 5; ++$i) {
        if (mirrorHost($url) !== $host) {
            throw new RuntimeException('Изменился домен. Проверьте адрес сервера игры и авторизацию.');
        }
        if (preg_match('~/login(?:\.aspx)?/?$~i', (string) parse_url($url, PHP_URL_PATH))) {
            throw new RuntimeException('Encounter запросил вход. Проверьте авторизацию и заново создайте cookies.');
        }
        if (isset($seen[$url])) {
            throw new RuntimeException('Циклическое перенаправление Encounter. Проверьте адрес игры и авторизацию.');
        }
        $seen[$url] = true;
        [$status, $next, $body] = $get($url);
        if (in_array($status, [301, 302, 303, 307, 308], true)) {
            if (!$next) {
                throw new RuntimeException('Encounter не указал адрес перенаправления.');
            }
            $url = $next;
            continue;
        }
        if ($status === 401 || $status === 403) {
            throw new RuntimeException("Encounter не разрешил просмотр (HTTP $status). Проверьте доступ аккаунта к игре.");
        }
        if ($status !== 200 || trim($body) === '') {
            throw new RuntimeException("Страница игры недоступна (HTTP $status).");
        }
        return [$url, $body];
    }
    throw new RuntimeException('Слишком много перенаправлений Encounter.');
}

function mirrorGet($curl, string $url): array
{
    curl_setopt($curl, CURLOPT_URL, $url);
    $body = curl_exec($curl);
    if ($body === false) {
        if (curl_errno($curl) === 60) {
            $reason = strtolower(curl_error($curl));
            $hint = match (true) {
                str_contains($reason, 'expired') => 'Срок действия сертификата истёк. Проверьте дату компьютера и сертификат сервера.',
                str_contains($reason, 'not yet valid') => 'Сертификат ещё не действует. Проверьте дату и время компьютера.',
                str_contains($reason, 'does not match'), str_contains($reason, 'no alternative certificate'),
                str_contains($reason, 'did not match') => 'Сертификат не соответствует домену. Проверьте адрес сервера игры.',
                str_contains($reason, 'issuer'), str_contains($reason, 'self-signed'),
                str_contains($reason, 'first certificate') => 'Не удалось построить цепочку доверия. Проверьте curl.cainfo в PHP сайта и цепочку сертификатов сервера.',
                default => 'Проверьте домен, дату и доверенные сертификаты PHP сайта (curl.cainfo).',
            };
            throw new RuntimeException('cURL 60. Не удалось проверить сертификат Encounter. ' . $hint);
        }
        throw new RuntimeException('Не удалось получить страницу Encounter. Код cURL ' . curl_errno($curl) . '.');
    }
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), curl_getinfo($curl, CURLINFO_REDIRECT_URL), $body];
}
