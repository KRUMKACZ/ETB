<!DOCTYPE html>

<html>
<head>
  <title>EnTeleBot</title>
  <link rel="icon" type="image/png" href="image/ico.png" />
  <!-- Latest compiled and minified CSS -->
  <link rel="stylesheet" href="../css/bootstrap.min.css">

  <!-- Optional theme -->
  <link rel="stylesheet" href="../css/news_style.css">
  <link rel="stylesheet" href="../css/ngrok.css">

  <!-- Новый стиль -->
  <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

  <!-- Latest compiled and minified JavaScript -->
  <script src="../js/bootstrap.min.js"></script>

</head>

<body>

  <?php  
  include_once $_SERVER['DOCUMENT_ROOT'].'/template/define/header.php';
  ?>
  <!-- Верия скрипта 1.6. (16 год) 8. (месяц) 22 (число) -->

  <div class="container">
    <div class="row content_one_ngrok">
     <div class="col-md-6">
      <form class="myform" name="myform" method="post" action="../script/ngrok.php">
        <p><i><input class="input" type="text" name="ngrok" id="" value="URL Forwarding"></i></p>
        <p><button class="send_buttom" name="send" type="submit">Установить</button></p>
      </form>
    </div>

    <div class="col-md-6">
      <p>В консоли Ngrok необходимо прописать:</p>
      <p style="color: #00FF00;"><i>ngrok http -bind-tls=true -host-header=NewEnTeleBot 80</i></p>
      <p>Сервер с SSL серитификатом установить через форму слева</p>
      <p>Пример: <i style="color: #00FF00;">https://7a20d50a.ngrok.io</i></p>
    </div>
  </div>

  <?php  
  include_once $_SERVER['DOCUMENT_ROOT'].'/template/define/footer.php';
  ?>

</div>
</body>
</html>