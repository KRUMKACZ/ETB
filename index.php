<?php

session_start();

// Проверяем, авторизован ли пользователь
if (! isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
    // Если пользователь не авторизован, перенаправляем на login.php
    header('Location: login.php');
    exit();
}

include_once 'template/tmp_index.php';
