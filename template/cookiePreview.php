<?php
require_once __DIR__ . '/../function/panelGuard.php';
if (empty($preview) || !class_exists(DOMDocument::class)) {
    return;
}
$doc = new DOMDocument();
$doc->loadHTML('<?xml encoding="UTF-8">' . $preview, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
$xpath = new DOMXPath($doc);
$box = $xpath->query('//*[@id="boxUser"]')->item(0);
// В панель выводим только экранированный текст профиля, без ссылок и значений полей.
$lines = [];
if ($box && $ok) {
    $visible = './/text()[normalize-space() and not(ancestor::script or ancestor::style or ancestor::noscript
        or ancestor::textarea or ancestor::select or ancestor::template or ancestor::button
        or ancestor::*[@hidden or @aria-hidden="true"])]';
    foreach ($xpath->query($visible, $box) as $node) {
        $text = trim(preg_replace('/\s+/u', ' ', $node->nodeValue));
        if ($text !== '' && !preg_match('/^(Выход|Выйти|Log\s*out|Sign\s*out)$/iu', $text)) {
            $lines[] = $text;
        }
    }
}
$badPassword = !$ok && preg_match('/(?:неправильный|неверный)\s+логин\s+или\s+пароль/iu', $doc->textContent);
?>
<section class="et-section et-tool et-profile">
    <h2>Профиль Encounter</h2>
    <?php if ($lines): ?>
        <strong><?= $escape(array_shift($lines)) ?></strong>
        <?php if ($lines): ?><p><?= $escape(implode(' · ', $lines)) ?></p><?php endif; ?>
    <?php elseif ($badPassword): ?>
        <strong class="et-denied">Неверный логин или пароль</strong>
        <p>Проверьте данные в настройках игры и сохраните изменения.</p>
    <?php else: ?>
        <p><?= $ok ? 'Вход подтверждён, но на странице нет данных профиля.' : 'Профиль недоступен. Подробности проверки указаны выше.' ?></p>
    <?php endif; ?>
</section>
