<?php
function etbWebhookUrl(string $input): string
{
    $url = trim($input);
    $parts = parse_url($url);
    if (!filter_var($url, FILTER_VALIDATE_URL) || strtolower($parts['scheme'] ?? '') !== 'https'
        || empty($parts['host']) || !filter_var($parts['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
        || !in_array($parts['port'] ?? 443, [443, 8443, 80, 88], true)
        || !preg_match('~^(?:/[a-zA-Z0-9_-]+)*(?:/codesend\.php)?$~D', rtrim($parts['path'] ?? '', '/'))) {
        throw new InvalidArgumentException('Укажите HTTPS-адрес сервера без параметров и фрагмента.');
    }
    $path = rtrim($parts['path'] ?? '', '/');
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    return 'https://' . strtolower($parts['host']) . $port . $path
        . (str_ends_with($path, '/codesend.php') ? '' : '/codesend.php');
}

function etbWebhookApi(string $method, array $fields): ?array
{
    $client = curl_init(API_URL . $method);
    curl_setopt_array($client, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 12,
    ]);
    $raw = curl_exec($client);
    $reply = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($reply) ? $reply : null;
}

function etbSetWebhook(string $address, callable $api): array
{
    try {
        $url = etbWebhookUrl($address);
    } catch (InvalidArgumentException $error) {
        return ['state' => 'error', 'title' => 'Проверьте адрес', 'message' => $error->getMessage()];
    }
    $before = $api('getWebhookInfo', []);
    if (($before['ok'] ?? false) === true && ($before['result']['url'] ?? null) === $url) {
        return ['state' => 'success', 'title' => 'Адрес уже установлен', 'message' => $url];
    }
    $set = $api('setWebhook', ['url' => $url]);
    if (($set['ok'] ?? null) === false) {
        $reason = match ($set['error_code'] ?? 0) {
            401, 404 => 'Проверьте токен бота в конфигурации Telegram.',
            429 => 'Слишком много запросов. Повторите попытку позже.',
            default => 'Проверьте публичный HTTPS-адрес и убедитесь, что туннель ngrok запущен.',
        };
        return ['state' => 'error', 'title' => 'Telegram отклонил запрос', 'message' => $reason];
    }
    $after = $api('getWebhookInfo', []);
    if (($after['ok'] ?? false) === true && ($after['result']['url'] ?? null) === $url) {
        return ['state' => 'success', 'title' => 'Адрес подтверждён Telegram', 'message' => $url];
    }
    return ['state' => 'warning', 'title' => 'Адрес не подтверждён',
        'message' => 'Не удалось подтвердить новый адрес. Проверьте соединение и повторите проверку.'];
}
