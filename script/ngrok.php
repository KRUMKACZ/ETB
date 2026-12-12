<?php
require_once __DIR__ . '/../function/panelGuard.php';
?>
  <link rel="stylesheet" href="../css/remodal.css">
  <script src="../js/sweetalert.js"></script>
  <script src="../js/functionNGRok.js"></script>

  <?php 
  include_once('../config/telegramConfig.php');

  if (!is_string($_POST['ngrok'] ?? null) || !defined('API_URL')) {
      return;
  }
  $ngrok = $_POST['ngrok'];
  $setWebhook = 'setWebhook?url=';
  $bot = API_URL . $setWebhook ;
  $phpSend = '/codesend.php';
  $urlWebHook = $bot.$ngrok.$phpSend;
  $file = file_get_contents($urlWebHook);

  switch ($file) {
  	case '{"ok":true,"result":true,"description":"Webhook was set"}':
  		echo "<div></div> <script>sweetSuccess();</script>";
  	break;

  	case '{"ok":true,"result":true,"description":"Webhook is already set"}':
  		echo "<div></div> <script>sweetSuccessTwo();</script>";
  	break;

  	default:
  		echo "<div></div> <script>sweeterror();</script>";
  	break;
  }

  ?>

