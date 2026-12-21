<?php
require_once __DIR__ . '/../function/panelGuard.php';
?>
<div class="row content-ngrok">
  <div class="col-12">
    <form class="myform" name="myform" method="post" action="../script/questtools.php">
      <p><i><input class="input" type="text" name="idGame" id="" placeholder="ID Game"></i></p>
      <p><i><input class="input" type="text" name="domenGame" id="" placeholder="Domen game"></i></p>

      <p><i><input class="input" type="text" name="search" id="" placeholder="Поиск"></i></p>
      <p><i><input class="input" type="text" name="logic" id="" placeholder="Логика"></i></p>
      <p><i><input class="input" type="text" name="speed" id="" placeholder="Доезды"></i></p>
      <p><i><input class="input" type="text" name="olimp" id="" placeholder="Олимпийка"></i></p>
      <p><i><input class="input" type="text" name="remove" id="" placeholder="Снятые уровни"></i></p>
      <p><i><input class="input" type="text" name="exclude" id="" placeholder="Исключить уровни"></i></p>
      <p>Домен игры вводить без протокола и слеша в конце в виде: arena.en.cx</p>
      <p>Номера уровней вводить цифрами через запяту: 1,2,3,4...</p>

      <p>
        <button class="send_buttom" name="send" type="submit">Результат</button>
      </p>
    </form>
  </div>
</div>
