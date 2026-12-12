<?php
require_once __DIR__ . '/mirror.php';

// Разрешаем адрес относительно конечной страницы, в том числе после HTTP 302.
function mirrorResolve(string $page, string $href): ?string
{
    $href = trim($href);
    if ($href === '' || preg_match('~[\x00-\x1f\x7f\\\\]~', $href)) {
        return null;
    }
    if (str_starts_with($href, '//')) {
        $href = 'https:' . $href;
    }
    $link = parse_url($href);
    if ($link === false || isset($link['user']) || isset($link['pass'])
        || !in_array(strtolower($link['scheme'] ?? 'https'), ['https', 'http'], true)
        || (isset($link['scheme']) && empty($link['host'])) || ($link['port'] ?? 443) !== 443) {
        return null;
    }
    $origin = parse_url($page);
    $host = strtolower($link['host'] ?? $origin['host']);
    if (!preg_match('/^[a-z0-9.-]+$/D', $host)) {
        return null;
    }
    $path = $link['path'] ?? '';
    if (!isset($link['host'])) {
        $current = $origin['path'] ?? '/';
        if ($path === '') {
            $path = $current;
            $link['query'] ??= $origin['query'] ?? null;
        } elseif ($path[0] !== '/') {
            $path = substr($current, 0, strrpos($current, '/') + 1) . $path;
        }
    }
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '..') {
            array_pop($parts);
        } elseif ($part !== '' && $part !== '.') {
            $parts[] = $part;
        }
    }
    $path = '/' . implode('/', $parts) . ($parts && preg_match('~/(?:\.{1,2})?$~D', $path) ? '/' : '');
    return 'https://' . $host . str_replace(' ', '%20', $path)
        . (isset($link['query']) ? '?' . str_replace(' ', '%20', $link['query']) : '')
        . (isset($link['fragment']) ? '#' . $link['fragment'] : '');
}

// В браузер передаётся только идентификатор. URL для серверного GET берётся из сессии.
function mirrorDestination(array $pages, $key, string $start): string
{
    if ($key === null) {
        return $start;
    }
    if (!is_string($key) || !isset($pages[$key])) {
        throw new RuntimeException('Ссылка устарела. Откройте зеркало заново из меню ETB.');
    }
    return $pages[$key];
}

function mirrorRender(string $html, string $page, string $endpoint, array &$pages): string
{
    $doc = new DOMDocument('1.0', 'UTF-8');
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html,
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD);
    $xp = new DOMXPath($doc);
    $base = $page;
    $originalBase = $xp->query('//base[@href]')->item(0);
    if ($originalBase) {
        $base = mirrorResolve($page, $originalBase->getAttribute('href')) ?? $page;
    }
    foreach ($xp->query('//base|//script|//iframe|//object|//embed|//meta[@http-equiv]|//meta[@charset]|//input[@type="hidden"]') as $node) {
        $node->parentNode->removeChild($node);
    }
    foreach ($xp->query('//link') as $node) {
        if (!in_array(strtolower($node->getAttribute('rel')), ['stylesheet', 'icon', 'shortcut icon'], true)) {
            $node->parentNode->removeChild($node);
        }
    }
    foreach ($xp->query('//*[@src or @background or @poster or @data-src] | //link[@href]') as $node) {
        if ($node->hasAttribute('data-src') && $node->nodeName === 'img') {
            $node->setAttribute('src', $node->getAttribute('data-src'));
        }
        foreach (['href', 'src', 'poster', 'background'] as $attr) {
            if (!$node->hasAttribute($attr)) {
                continue;
            }
            $raw = $node->getAttribute($attr);
            if (str_starts_with($raw, 'data:image/')) {
                continue;
            }
            $url = mirrorResolve($base, $raw);
            if ($url !== null) {
                $node->setAttribute($attr, $url);
            } else {
                $node->removeAttribute($attr);
            }
        }
    }
    foreach ($xp->query('//a|//area') as $node) {
        $href = trim($node->getAttribute('href'));
        foreach (['target', 'href', 'ping', 'download'] as $attr) {
            $node->removeAttribute($attr);
        }
        if (str_starts_with($href, '#')) {
            $node->setAttribute('href', $endpoint . $href);
            continue;
        }
        $url = mirrorResolve($base, $href);
        if (!$url || parse_url($url, PHP_URL_HOST) !== mirrorHost($page)) {
            continue;
        }
        [$url, $fragment] = array_pad(explode('#', $url, 2), 2, null);
        if (preg_match('~(?:^|/)(?:logout|logoff|signout)(?:\.aspx)?(?:[/?]|$)~i', rawurldecode($url))) {
            continue;
        }
        $id = hash('sha256', $url);
        $pages[$id] = $url;
        $node->setAttribute('href', explode('?', $endpoint, 2)[0] . '?page=' . $id
            . ($fragment !== null ? '#' . $fragment : ''));
    }
    foreach ($xp->query('//form') as $form) {
        $form->removeAttribute('action');
    }
    $root = $doc->documentElement;
    if (!$root) {
        throw new RuntimeException('Не удалось разобрать страницу Encounter.');
    }
    $head = $doc->getElementsByTagName('head')->item(0) ?? $root->insertBefore($doc->createElement('head'), $root->firstChild);
    $baseTag = $doc->createElement('base');
    $baseTag->setAttribute('href', $base);
    $head->insertBefore($baseTag, $head->firstChild);
    return '<!doctype html>' . $doc->saveHTML($root);
}
