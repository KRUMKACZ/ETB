<?php 
$ngrok = ($_POST['ngrok']);
$bot = 'https://api.telegram.org/bot337974287:AAH_v-_BRQ3xUZE9jQU53qeWFed6DjhRlYE/setWebhook?url=';
$phpSend = '/codesend.php';
$urlWebHook = $bot.$ngrok.$phpSend;
file_get_contents($urlWebHook);

echo "Сервер NgRok установлен!";

?>