<?php
require_once __DIR__ . '/../function/panelGuard.php';
?>
<div id="result" aria-live="polite"></div>
<button id="endGame" class="submit submit-stop-monitoring" type="button">Остановить мониторинг</button>
<script>
(() => {
    const result = document.getElementById('result');
    function refresh() {
        if (!result.isConnected) return;
        $.ajax({url: '/script/main.php', cache: false, timeout: 3500})
            .done(html => { if (result.isConnected) $(result).html(html); })
            .always(() => { if (result.isConnected) setTimeout(refresh, 1500); });
    }
    refresh();
})();
</script>
