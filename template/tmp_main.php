<?php
include_once $_SERVER['DOCUMENT_ROOT'].'/config/db_config.php'; 
include_once $_SERVER['DOCUMENT_ROOT'].'/config/database.php'; 
?>

<!DOCTYPE html>

<html>
<head>
  <title>Настройка робота</title>
  <link rel="icon" type="image/png" href="image/ico.png" />
  <link rel="stylesheet" type="text/css" href="../css/form_main.css">

  <!-- Latest compiled and minified CSS -->
  <link rel="stylesheet" href="../css/bootstrap.min.css">

  <!-- Optional theme -->
  <link rel="stylesheet" href="../css/news_style.css">

  <!-- Новый стиль -->
  <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

  <!-- Latest compiled and minified JavaScript -->
  <script src="../js/bootstrap.min.js"></script>

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.0/jquery.min.js"></script>

 <!-- <script src="../js/post_header.js"></script> -->
</head>

<body>
  <div class="line_top">
    <?php  echo "$dbConnectTrue"; ?>
    <div class="text_logo"><b>En</b>TeleBot <br>
      <div class="mouse_style">[летучие мыши]</div>
    </div>
  </div>

  <div class="container">
    <div class="row">
      <form class="myform" name="selectConfig" method="post" action="../script/form_handler.php">

        <div class="row padding_input">
          <div class="col-md-5">
            <div class="col-xs-12">Логин</div>
            <div class="col-xs-12">
              <input class="inpit_mainForm" name="login" type="text" maxlength="20" value="Viruss_demo"  required />
            </div>
          </div>
          <div class="col-md-7">
            - по умолчанию Viruss_bot
          </div>
        </div>

        <div class="row padding_input">
          <div class="col-md-5">
            <div class="col-xs-12">Пароль</div>
            <div class="col-xs-12">
              <input class="inpit_mainForm" name="password" type="password" maxlength="20" value="Virus1850" required />
            </div>
          </div>
          <div class="col-md-7">
            
          </div>
        </div>

        <div class="row padding_input">
          <div class="col-md-5">
            <div class="col-xs-12">Сервер игры</div>
            <div class="col-xs-12">
              <input class="inpit_mainForm" name="server_game" type="url" maxlength="30" required />
            </div>
          </div>
          <div class="col-md-7">
            / в конце обязательно!
          </div>
        </div>

        <div class="row padding_input">
          <div class="col-md-5">
            <div class="col-xs-12">Номер игры</div>
            <div class="col-xs-12">
              <input class="inpit_mainForm" name="nomber_game" type="number" maxlength="10" value="25438" required />
            </div>
          </div>
          <div class="col-md-7">
            - 5 циферный номер в конце ссылки на игру
          </div>
        </div>

        <div class="row padding_input">
          <div class="col-md-5">
            <div class="col-xs-12">Номер уровня</div>
            <div class="col-xs-12">
              <input class="inpit_mainForm" style="width: 230px;" name="nomber_level" type="number" maxlength="3" value="0" required />
            </div>
          </div>
          <div class="col-md-7">
           - 0 по умолчанию
         </div>
       </div>


       <div class="row padding_input">
        <div class="col-md-5">
          <div class="col-xs-12">ID чата Telegram</div>
          <div class="col-xs-12">
            <input class="inpit_mainForm" style="width: 230px;" name="id_chat" type="number" maxlength="3" value="-1001052555938" required />
          </div>
        </div>
        <div class="col-md-7">
         - определение по команде /chatid <br>
         - по умолчанию ID тестового чата (-1001052555938)
       </div>
     </div>

     <div class="row padding_input">
       <div class="col-md-6">
         <button class="submit" name="submit" type="submit" value="">Сохранить</button>
         <button class="submit" name="reset" type="reset" value="">Очистить</button>
       </div>
     </div>

   </form>


   <div class="row padding_input">
     <div class="col-md-6">
      <a href="../template/tmp_ngrok.php">Установить NgRok</a>
    </div>
  </div>

  <div class="row padding_input">
   <div class="col-md-6">
     <button class="submit_cookes" name="submit" onclick="location.href='../script/autorise_cook.php'" type="submit" value="">Создать cookes</button>
     <button class="submit_rob" name="submit" onclick="location.href='../template/tmp_parser.php'" type="submit" value="">Запустить робота</button>
   </div>
 </div>

 <div class="row padding_input">
   <div class="col-md-6 col-md-offset-3">
     © 2016 - 2017 Marmysh Siarhei / NightCity <b>En</b>TeleBot <a href="news.php">v17.7 09 demo</a>
   </div>
 </div>


</div>
</div>
</body>
</html>