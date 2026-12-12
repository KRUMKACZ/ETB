<?php
require_once __DIR__ . '/../function/panelGuard.php';
if (empty($preview) || !class_exists(DOMDocument::class)) {
    return;
}

// Временный просмотр только видимой разметки. Не копируем URL, формы и сценарии.
$doc = new DOMDocument();
$doc->loadHTML('<?xml encoding="UTF-8">' . $preview, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
$root = $doc->getElementsByTagName('body')->item(0);
$render = static function (DOMNode $node) use (&$render, $escape): string {
    if ($node instanceof DOMText) {
        return $escape($node->textContent);
    }
    if (!$node instanceof DOMElement || $node->hasAttribute('hidden')) {
        return '';
    }
    $tag = strtolower($node->tagName);
    if (in_array($tag, ['script','style','textarea','select','iframe','object','template','svg','noscript'], true)) {
        return '';
    }
    if ($tag === 'input') {
        return strtolower($node->getAttribute('type')) === 'password' ? '<span>[Поле пароля]</span>' : '';
    }
    if ($tag === 'br' || $tag === 'hr') {
        return "<$tag>";
    }
    $body = '';
    foreach ($node->childNodes as $child) {
        $body .= $render($child);
    }
    if (!in_array($tag, ['p','div','a','h1','h2','h3','h4','strong','b','em','i','ul','ol','li','tr','td','th','small'], true)) {
        return $body;
    }
    // Секции таблиц выводим обычными блоками, чтобы контент не сжимался в узкую колонку.
    if (in_array($tag, ['tr','td','th'], true)) {
        $tag = 'div';
    }
    return "<$tag>$body</$tag>";
};
$style = <<<'HTML'
<!doctype html><meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; form-action 'none'; base-uri 'none'">
<style>
body{background:#152025;color:#e3edf0;font:15px/1.5 system-ui,sans-serif;margin:18px;overflow-wrap:anywhere}
a,span{color:#61dec6}h1,h2,h3,h4{margin:1em 0 .4em}p{margin:.5em 0}hr{border:0;border-top:1px solid #35454d}
</style>
HTML;
?>
<details class="et-section et-tool" open>
    <summary>Предпросмотр Encounter</summary>
    <p>Последняя полученная страница. Ссылки и формы отключены.</p>
    <iframe title="Предпросмотр Encounter" sandbox="" referrerpolicy="no-referrer"
        style="display:block;width:100%;height:65vh;border:1px solid #35454d;border-radius:10px;margin-top:14px"
        srcdoc="<?= $escape($style . ($root ? $render($root) : 'Нет содержимого')) ?>"></iframe>
</details>
