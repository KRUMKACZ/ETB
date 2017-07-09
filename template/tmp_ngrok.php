<!DOCTYPE html>

<html>

<head>
  <title>EnTeleBot</title>

  <!-- Latest compiled and minified CSS -->
  <link rel="stylesheet" href="../css/bootstrap.min.css">

  <!-- Optional theme -->
  <link rel="stylesheet" href="../css/ngrok.css">

  <!-- Новый стиль -->
  <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

  <!-- Latest compiled and minified JavaScript -->
  <script src="../js/bootstrap.min.js"></script>

</head>

<body>
  <div class="line_top">
    <div class="text_logo"><b>En</b>TeleBot <br>
      <div class="mouse_style">[летучие мыши]</div>
    </div>
  </div>
  <!-- Верия скрипта 1.6. (16 год) 8. (месяц) 22 (число) -->

  <div class="container">
    <div class="row content_one">
     <div class="col-md-6">

      <form class="myform" name="myform" method="post" action="../script/ngrok.php">
        <input class="input" type="text" name="ngrok" id="">
        <button class="send" name="send" type="submit">Установить</button>
      </form>

    </div>
    <div class="col-md-6">
      <p>В консоли Ngrok необходимо прописать:</p>
      <p style="color: #00FF00;"><i>ngrok http -host-header=entelebot.by 80</i></p>
      <p>Сервер с SSL серитификатом установить через форму слева</p>

    </div>
  </div>

  <div class="row content_two">
   <div class="col-md-6 col-md-offset-3">
     © 2016 - 2017 Marmysh Siarhei / NightCity <b>En</b>TeleBot <a href="news.php">v17.7 09 demo</a>
   </div>
 </div>

</div>

</body>
</html>