<?php
require_once __DIR__ . '/../function/panelGuard.php';
?>
<section class="et-section et-tool">
    <h2><span>1</span>Запуск ngrok</h2>
    <label for="coords">Команда для консоли</label>
    <div class="et-tool-row">
        <textarea id="coords" rows="1" readonly spellcheck="false">ngrok http --host-header=ETB 80</textarea>
        <button id="coordsButton" class="send_buttom" type="button" aria-live="polite">Копировать</button>
    </div>
    <p>Если у сервера уже есть публичный HTTPS-адрес, переходите сразу ко второму шагу.</p>
</section>
<form class="et-section et-tool myform" name="myform" method="post" action="/script/ngrok.php">
    <h2><span>2</span>Привязка Telegram</h2>
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <label for="ngrokUrl">Публичный адрес сервера</label>
    <div class="et-tool-row">
        <input class="input" required type="url" inputmode="url" name="ngrok" id="ngrokUrl" placeholder="https://example.ngrok-free.app/" aria-describedby="ngrokHint" spellcheck="false" autocapitalize="off">
        <button class="send_buttom et-primary" name="send" type="submit">Установить</button>
    </div>
    <p id="ngrokHint">Вставьте HTTPS-адрес из строки Forwarding или адрес своего сервера. Конечный слеш необязателен.</p>
    <div class="et-hook" role="status" aria-live="polite" hidden>
        <span aria-hidden="true"></span>
        <div><strong></strong><p></p></div>
        <button type="button" aria-label="Закрыть уведомление">×</button>
    </div>
</form>
<script src="/js/ngrok.js?v=410"></script>
