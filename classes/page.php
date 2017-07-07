<!DOCTYPE html>

<html>

<head>
  <title>Настройка робота</title>
  <link rel="icon" type="image/png" href="image/ico.png" />
  <link rel="stylesheet" type="text/css" href="style/main.css">

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.0/jquery.min.js"></script>

  <script type="text/javascript">
    $(document).ready(function(){
    $(".myform").submit(function() { //устанавливаем событие отправки для формы с id=form
            var form_data = $(this).serialize(); //собераем все данные из формы
            $.ajax({
            type: "POST", //Метод отправки
            url: "script/form_handler.php", //путь до php фаила отправителя
            data: form_data,
            success: function() {
                   //код в этом блоке выполняется при успешной отправке сообщения
                   alert("Ваше сообщение отпрвлено!");
            }});
    });
});
</script>
</head>

<body>

<?php 

include 'script/db_config.php';  
include 'script/database.php'; 
?>

<div class="line_top">
    <div class="text_logo"><b>En</b>TeleBot <br>
    <div class="mouse_style">[летучие мыши]</div>
    </div>
</div>


<div class="content">

<form class="myform" name="myform" method="post">
   <div class="log">
      Логин<br>
      <input style="width: 230px; margin-top: 1px" name="login" type="text" maxlength="20"  required />
   </div>

   <div class="pass">
      Пароль<br>
     <input style="width: 230px; margin-top: 2px" name="password" type="text" maxlength="20" required />
   </div>

   <div class="server_game">
      Сервер игры<br>
      <input style="width: 230px; margin-top: 2px" name="server_game" type="url" maxlength="30" required /> <i>- / в конце обязательно!</i>
   </div>

    <div class="nomber_game">
      Номер игры<br>
      <input style="margin-top: 2px" name="nomber_game" type="number" maxlength="10" required />
   </div>

   <div class="nomber_level">
      Номер уровня<br>
      <input style="width: 130px; margin-top: 2px" name="nomber_level" type="number" maxlength="3" value="0" required /> <i>- 0 по умолчанию</i>
   </div>

   <div class="id_chat">
      ID чата Telegram <br>
      <input style="width: 130px; margin-top: 2px" name="id_chat" type="number" maxlength="3" value="<? echo $chatid; ?>" required /> <i>- по умолчанию определяется автоматически</i>
   </div>

   <div class="subm">
   <button class="submit" name="submit" type="submit" value="">Сохранить</button>
   <button class="submit" name="reset" type="reset" value="">Очистить</button>
   </div>
</form>

    <div class="subm_cookes">
    <button class="submit_cookes" name="submit" onclick="location.href='autorise_cook.php'" type="submit" value="">Создать cookes</button>
    </div>

    <div class="subm_rob">
    <button class="submit_rob" name="submit" onclick="location.href='parser.php'" type="submit" value="">Запустить робота</button>
    </div>


<div class="autor">© 2016 - 2017 Marmysh Siarhei / NightCity <b>En</b>TeleBot <a href="news.php">v17.6 03</a></div>
</div>

<!-- (XX)-год (XX)-месяц (XX)-дата -->
<!-- Пример: v1.7.6 03 - 03.06.17 --> 

</body>
</html>