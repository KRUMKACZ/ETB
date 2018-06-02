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

</head>

<body>
  <?php  
  include_once $_SERVER['DOCUMENT_ROOT'].'/template/define/header.php';
  ?>

<div></div>
  <div class="container">
    <div class="row">
      <form id="form" class="myform" name="selectConfig" method="post" action="../script/form_handler.php">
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
              <input class="inpit_mainForm" name="serverGame" type="url" maxlength="30" value="http://demo.en.cx/" required />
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
              <input class="inpit_mainForm" name="nomberGame" type="number" maxlength="10" value="27936" required />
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
              <input class="inpit_mainForm" style="width: 230px;" name="nomberLevel" type="number" maxlength="3" value="0" required />
            </div>
          </div>
          <div class="col-md-7">
           - 0 по умолчанию
         </div>
       </div>


       <div class="row padding_input">
        <div class="col-md-5">
          <div class="col-xs-12">ID полевого чата Telegram</div>
          <div class="col-xs-12">
            <input class="inpit_mainForm" style="width: 230px;" name="idСhat" type="number" maxlength="3" value="-1001052555938" required />
          </div>
        </div>
        <div class="col-md-7">
         - определение по команде /chatid <br>
         - по умолчанию ID тестового чата (-1001052555938)
       </div>
     </div>

     <div class="row padding_input">
      <div class="col-md-5">
        <div class="col-xs-12">ID штабного чата Telegram</div>
        <div class="col-xs-12">
          <input class="inpit_mainForm" style="width: 230px;" name="idСhatCore" type="number" maxlength="3" value="-1001052555938" required />
        </div>
      </div>
      <div class="col-md-7">
       - определение по команде /chatid <br>
       - по умолчанию ID тестового чата (-1001052555938)
     </div>
   </div>

     <div class="row padding_input">
       <div class="col-md-6">
         <button class="submit" name="selectConfig" type="submit" value="">Сохранить</button>
         <button class="submit" name="reset" type="reset" value="">Очистить</button>
       </div>
     </div>

   </form>

   <div class="row padding_input">
     <div class="col-md-6">
          <button class="submit submit_NgRok" name="submit" onclick="location.href='../template/tmp_ngrok.php'" type="submit" value="">Установить NgRok</button>
    </div>
  </div>

  <div class="row padding_input">
   <div class="col-md-6">
     <button class="submit submit_rob" name="submit" onclick="location.href='../script/autorise_cook.php'" type="submit" value="">Создать cookes</button>
     <button class="submit submit_rob" name="submit" onclick="location.href='../template/tmp_parser.php'" type="submit" value="">Запустить робота</button>
   </div>
 </div>

  <?php  
  include_once $_SERVER['DOCUMENT_ROOT'].'/template/define/footer.php';
  ?>

</div>
</div>

</body>
</html>