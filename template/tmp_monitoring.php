<!-- Timer -->
<script>
    $(function() {

        function AjaxContent() {
            $.ajax({
                url: '../script/main.php',
                cache: false,
                timeout: 3500,
                success: function(data) {
                    $("#result").html(data);
                    clearTimeout(timerId);
                    timer();
                },
                error: function(xhr) {
                    //alert("Ошибка: " + xhr.status + " " + xhr.statusText);
                }
            });

            ////////////////////////////////////////////////////////////////////////
            // Контр таймер

            function reloadLocation() {
                location.reload(true);
                //alert("Контр таймер"); // УБРАТЬ СООБЩЕНИЕ ПОСЛЕ ТЕСТИРОВАНИЯ СКРИПТА!!!!!!!!!!
            }
            var timerId = setTimeout(reloadLocation, 4000);

            // Контр таймер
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

<div id="result">
</div>

<div class="row">
    <div class="col-6">
    <button id="endGame" class="submit submit-stop-monitoring" name="timeLog" type="submit" value="">Остановить мониторинг</button>
</div>
