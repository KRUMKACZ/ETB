<?php
require_once __DIR__ . '/mirror.php';

function etbCookieClient(array $headers): CurlHandle
{
    $client = curl_init();
    curl_setopt_array($client, [
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_COOKIEFILE => '',
    ]);
    return $client;
}

// Не включаем заголовки, адреса перенаправлений и тело ответа в отчёт.
function etbCookieFetch(CurlHandle $client, string $url, array &$report): array
{
    [$code, $next, $html] = mirrorGet($client, $url);
    $report['http'][] = $code;
    return [$code, $next, $html];
}

function etbCheckAccount(string $html): void
{
    if (trim($html) === '') {
        throw new RuntimeException('Encounter вернул пустую страницу.');
    }
    $doc = new DOMDocument();
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($doc);
    if ($xpath->query('//input[translate(@type,"PASSWORD","password")="password"]')->length) {
        throw new RuntimeException('Encounter снова показал форму входа. Проверьте логин и пароль.');
    }
    foreach ($xpath->query('//a[@href] | //button') as $node) {
        $path = (string) parse_url($node->getAttribute('href'), PHP_URL_PATH);
        if (preg_match('~(?:^|/)(?:logout|logoff|signout)(?:\.aspx)?/?$~i', $path)
            || preg_match('/^\s*(?:Выход|Выйти|Log\s*out|Sign\s*out)\s*$/iu', $node->textContent)) {
            return;
        }
    }
    throw new RuntimeException('Вход не подтверждён. На странице нет признаков активной сессии Encounter.');
}

function etbCreateSession(array $settings, string $target, callable $clientFactory): array
{
    $report = ['host' => '', 'http' => [], 'count' => 0, 'step' => 0, 'error' => ''];
    $tmp = $lock = null;
    try {
        if (!isset($settings[0], $settings[1], $settings[3]) || trim($settings[0]) === '' || $settings[1] === '') {
            throw new RuntimeException('Сохраните логин, пароль и адрес сервера в настройках игры.');
        }
        $host = mirrorHost(trim($settings[3]));
        $report['host'] = $host;
        $base = 'https://' . $host . '/';
        $dir = dirname($target);
        if (!is_dir($dir) || !is_writable($dir) || is_link($target)
            || (file_exists($target) && (!is_file($target) || !is_writable($target)))) {
            throw new RuntimeException('Нет доступа для записи. Проверьте каталог files и файл cookies.txt.');
        }
        $lock = @fopen($target . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Не удалось заблокировать запись. Проверьте права или дождитесь завершения другого запроса.');
        }
        $client = $clientFactory();
        curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query([
            'socialAssign' => 0, 'Login' => $settings[0], 'Password' => $settings[1],
            'EnButton1' => 'Вход', 'ddlNetwork' => 1,
        ]));
        [$code, $next, $html] = etbCookieFetch($client, $base . 'Login.aspx', $report);
        if ($code === 401 || $code === 403) {
            throw new RuntimeException('Encounter отклонил вход. Проверьте данные аккаунта и доступ к домену.');
        }
        if ($code === 200) {
            etbCheckAccount($html);
            $next = $base;
        } elseif (!in_array($code, [301, 302, 303, 307, 308], true) || !$next) {
            throw new RuntimeException("Неожиданный ответ на запрос входа (HTTP $code).");
        }
        if (mirrorHost($next) !== $host || preg_match('~/login(?:\.aspx)?/?$~i', parse_url($next, PHP_URL_PATH) ?? '')) {
            throw new RuntimeException('Вход не подтверждён. Сервер направил на другой домен или обратно к форме входа.');
        }
        $report['step'] = 1;
        $rows = curl_getinfo($client, CURLINFO_COOKIELIST);
        if (!$rows) {
            throw new RuntimeException('Сервер не выдал cookies или cURL не принял их.');
        }
        $report['count'] = count($rows);
        $report['step'] = 2;
        // cURL уже сформировал строки в формате Netscape, включая #HttpOnly_.
        $contents = "# Netscape HTTP Cookie File\n" . implode("\n", $rows) . "\n";
        $tmp = @tempnam($dir, 'etb-session-');
        if (!$tmp || realpath(dirname($tmp)) !== realpath($dir)
            || @file_put_contents($tmp, $contents, LOCK_EX) !== strlen($contents)
            || @file_get_contents($tmp) !== $contents) {
            throw new RuntimeException('Не удалось записать и прочитать временный файл cookies. Проверьте права и свободное место.');
        }
        $report['step'] = 3;
        // Новый клиент не наследует пароль или cookies исходного запроса.
        $check = $clientFactory();
        curl_setopt($check, CURLOPT_COOKIEFILE, $tmp);
        [, $page] = mirrorPage($base, $next, function ($url) use ($check, &$report) {
            return etbCookieFetch($check, $url, $report);
        });
        etbCheckAccount($page);
        $report['step'] = 4;
        if (!@rename($tmp, $target)) {
            throw new RuntimeException('Не удалось заменить cookies.txt. Проверьте права и блокировку файла.');
        }
        $tmp = null;
        $report['step'] = 5;
    } catch (RuntimeException $error) {
        $report['error'] = $error->getMessage();
    } catch (Throwable $error) {
        $report['error'] = 'Не удалось выполнить проверку. Проверьте конфигурацию PHP, cURL и DOM.';
    } finally {
        if ($tmp && is_file($tmp)) {
            @unlink($tmp);
        }
        if ($lock) {
            fclose($lock);
        }
    }
    return $report;
}
