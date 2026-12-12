<?php
require_once __DIR__ . '/../function/panelGuard.php';
?>
<div class="row">
    <div class="col-6">
        <form class="myform" name="myform" method="post" action="../script/ngrok.php">
            <p><i><input class="input" type="text" name="ngrok" id="" placeholder="URL Forwarding"></i></p>
            <p><button class="send_buttom" name="send" type="submit">Установить</button></p>
        </form>
    </div>

    <div class="col-6">
        <p>В консоли Ngrok необходимо прописать:</p>
        <textarea id='coords' class='styleCoordes' readonly>ngrok http --host-header=ETB 80</textarea>
        <div id='coordsButton' class='styleCoordesButton' type='button'>Copy</div>
        <br>
        <br>
        <p>Сервер с SSL серитификатом установить через форму слева (/ в конце обязателен!!!)</p>
        <p>Пример: <i style="color: #00FF00;"> https://0ddd-5-173-139-87.ngrok-free.app/</i></p>
    </div>
</div>
<script src="../js/ngrok.js"></script>
