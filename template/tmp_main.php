<!DOCTYPE html>

<html>

<head>
  <title>Настройка робота</title>
  <link rel="icon" type="image/png" href="image/ico.png" />
  <link rel="stylesheet" type="text/css" href="../css/main.css">

  <!-- Latest compiled and minified CSS -->
  <link rel="stylesheet" href="../css/bootstrap.min.css">

  <!-- Optional theme -->
  <link rel="stylesheet" href="../css/news_style.css">

  <!-- Новый стиль -->
  <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

  <!-- Latest compiled and minified JavaScript -->
  <script src="../js/bootstrap.min.js"></script>

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.0/jquery.min.js"></script>

  <script type="text/javascript">
    $(document).ready(function(){
    $(".myform").submit(function() { //устанавливаем событие отправки для формы с id=form
            var form_data = $(this).serialize(); //собераем все данные из формы
            $.ajax({
            type: "POST", //Метод отправки
            url: "../script/form_handler.php", //путь до php фаила отправителя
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


<!-- 
<?php
include '../config/telegram_config.php';
?>
-->

<div class="line_top">
  <div class="text_logo"><b>En</b>TeleBot <br>
    <div class="mouse_style">[летучие мыши]</div>
  </div>
</div>

<div class="container">
  <div class="row">

    <form class="myform" name="myform" method="post">

      <div class="row">
        <div class="col-md-5">
          <div class="col-xs-12">Логин</div>
          <div class="col-xs-12">
            <input style="width: 230px; margin-top: 1px" name="login" type="text" maxlength="20"  required />
          </div>
        </div>
        <div class="col-md-7">
          Инофо
        </div>
      </div>

      <div class="row">
        <div class="col-md-5">
          <div class="col-xs-12">Пароль</div>
          <div class="col-xs-12">
            <input style="width: 230px; margin-top: 2px" name="password" type="text" maxlength="20" required />
          </div>
        </div>
        <div class="col-md-7">
          Инофо
        </div>
      </div>

      <div class="row">
        <div class="col-md-5">
          <div class="col-xs-12">Сервер игры</div>
          <div class="col-xs-12">
            <input style="width: 230px; margin-top: 2px" name="server_game" type="url" maxlength="30" required />
          </div>
        </div>
        <div class="col-md-7">
          / в конце обязательно!
        </div>
      </div>

      <div class="row">
        <div class="col-md-5">
          <div class="col-xs-12">Номер игры</div>
          <div class="col-xs-12">
            <input style="margin-top: 2px" name="nomber_game" type="number" maxlength="10" required />
          </div>
        </div>
        <div class="col-md-7">
          Иноф
        </div>
      </div>

      <div class="row">
        <div class="col-md-5">
          <div class="col-xs-12">Номер уровня</div>
          <div class="col-xs-12">
            <input style="width: 130px; margin-top: 2px" name="nomber_level" type="number" maxlength="3" value="0" required />
          </div>
        </div>
        <div class="col-md-7">
         - 0 по умолчанию
       </div>
     </div>


     <div class="row">
      <div class="col-md-5">
        <div class="col-xs-12">ID чата Telegram</div>
        <div class="col-xs-12">
          <input style="width: 130px; margin-top: 2px" name="id_chat" type="number" maxlength="3" value="<? echo $chatid; ?>" required />
        </div>
      </div>
      <div class="col-md-7">
       - определение по команде /chatid
     </div>
   </div>

   <div class="row">
     <div class="col-md-6">
       <button class="submit" name="submit" type="submit" value="">Сохранить</button>
       <button class="submit" name="reset" type="reset" value="">Очистить</button>
     </div>
   </div>

 </form>


 <div class="row">
   <div class="col-md-6">
    <a href="../template/tmp_ngrok.php">Установить NgRok</a>
  </div>
</div>

<div class="row">
 <div class="col-md-6">
   <button class="submit_cookes" name="submit" onclick="location.href='../script/autorise_cook.php'" type="submit" value="">Создать cookes</button>
   <button class="submit_rob" name="submit" onclick="location.href='../template/tmp_parser.php'" type="submit" value="">Запустить робота</button>
 </div>
</div>

<div class="row">
 <div class="col-md-6 col-md-offset-3">
   © 2016 - 2017 Marmysh Siarhei / NightCity <b>En</b>TeleBot <a href="news.php">v17.7 09 demo</a>
 </div>
</div>


</div>
</div>


<!-- (XX)-год (XX)-месяц (XX)-дата -->
<!-- Пример: v1.7.6 03 - 03.06.17 --> 


</body>
</html>