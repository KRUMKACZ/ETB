<!-- Timer -->
<script>
$(function() {

    function AjaxContent() {
        $.ajax({
            url: '../script/main.php',
            cache: false,
            timeout: 2500,
            success: function(data) {
                $("#result").html(data);
                clearTimeout(controlTimerId);
                timer();
            },
            error: function(xhr) {
                alert("Ошибка: " + xhr.status + " " + xhr.statusText);
            }
        });

        ////////////////////////////////////////////////////////////////////////
        // Контр таймер при тайм-ауте

        var controlTimerId = setTimeout(AjaxContent, 3000); // reloadLocation

        // Контр таймер при тайм-ауте
        ////////////////////////////////////////////////////////////////////////
        //return false;
    }

    function timer() {
        setTimeout(AjaxContent, 1000); // 600 по умолчанию
    }
    timer();
});
</script>
<!-- Timer -->

<div id="result" class="result">
</div>

<div class="row">
    <div class="col-6">
        <button id="endGame" class="submit submit-stop-monitoring" name="timeLog" type="submit" value="">Остановить мониторинг</button>
    </div>
