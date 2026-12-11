<?php
set_time_limit(0);

while (true) {

    // Выполняем внешний файл
    include 'main.php';
    
    // Ожидание 1,5 секунду перед следующей итерацией
    sleep(1.5);
}
