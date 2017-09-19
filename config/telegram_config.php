<?php

        define('BOT_TOKEN', '337974287:AAH_v-_BRQ3xUZE9jQU53qeWFed6DjhRlYE'); //меняете на свой
        define('API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');

/*
$botToken = "337974287:AAH_v-_BRQ3xUZE9jQU53qeWFed6DjhRlYE";
$website = "https://api.telegram.org/bot".$botToken;
$update = file_get_contents($website."/getupdates");
$updateArray = json_decode($update, TRUE);
$num = count($updateArray["result"]);
$num = $num - 1;
$chatid = $updateArray["result"]["$num"]["message"]["chat"]["id"];
*/
?>