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
    <label for="ngrokUrl">Публичный адрес сервера</label>
    <div class="et-tool-row">
        <input class="input" type="text" inputmode="url" name="ngrok" id="ngrokUrl" placeholder="https://example.ngrok-free.app/" aria-describedby="ngrokHint" spellcheck="false" autocapitalize="off">
        <button class="send_buttom et-primary" name="send" type="submit">Установить</button>
    </div>
    <p id="ngrokHint">Вставьте HTTPS-адрес из строки Forwarding или адрес своего сервера. В конце обязательно добавьте <code>/</code></p>
</form>
<script src="/js/ngrok.js?v=406"></script>
