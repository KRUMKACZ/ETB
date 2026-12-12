<?php
require_once __DIR__ . '/../function/panelGuard.php';
if (!isset($data['html'])) {
    return;
}
// Стили применяются только к локальному предпросмотру, без доступа к DOM панели.
$previewStyle = <<<'HTML'
<style>
html,body {margin:0!important;padding:0!important;background:#152025!important;color:#e3edf0!important}
html {overflow-x:clip;color-scheme:dark}
body {padding:12px!important;font:15px/1.5 system-ui,sans-serif}
body,body * {box-sizing:border-box!important;min-width:0!important;max-width:100%!important;
    overflow-wrap:anywhere!important;white-space:normal!important}
body :is(div,main,section,header,footer,nav,form,table,tbody,tr,th,td,span,p,font,h1,h2,h3,li,ul) {
    background:transparent!important;color:inherit!important;border-color:#35454d!important}
body table {width:100%!important;table-layout:fixed!important;border-collapse:collapse}
/* Внешние таблицы Encounter должны учитывать ширину ячеек и после первой строки. */
body table:has(#tdContent) {table-layout:auto!important}
body #tdContent {width:99%!important;height:auto!important}
body :is(pre,code,textarea) {white-space:pre-wrap!important}
body img {height:auto!important}
body a,body a * {color:#61dec6!important}
@media(max-width:680px) {
    body #tdContent {width:100%!important}
    body :is(table,tbody,thead,tfoot,tr,th,td) {display:block!important;width:100%!important;height:auto!important;float:none!important}
}
</style>
HTML;
?>
<iframe class="et-preview" title="Страница Encounter после авторизации" sandbox=""
    style="width:100%;height:clamp(480px,75vh,1000px);box-sizing:border-box"
    srcdoc="<?= htmlspecialchars($data['html'] . $previewStyle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></iframe>
