<?php

$link_db = $_SERVER['DOCUMENT_ROOT'].'/files/data.txt'; // Открываем файл
// Чтение из файла
$array = file($link_db, FILE_IGNORE_NEW_LINES);
$login = $array[0];
$password = $array[1];


function curl_get($url, $referer='http://nightcity.en.cx/Default.aspx') {
$curl = curl_init(); // инициализируем cURL
//Дальше устанавливаем опции запроса в любом порядке
//Здесь устанавливаем URL к которому нужно обращаться
curl_setopt($curl, CURLOPT_URL, $url);
//Настойка опций cookie

curl_setopt($curl, CURLOPT_COOKIEFILE, realpath($_SERVER['DOCUMENT_ROOT'].'/files/cookies.txt'));//считать куки из файла
//устанавливаем наш вариат клиента (браузера) и вид ОС
//шлем заголовки
$headers = array();
$headers[] = 'Accept: image/gif, image/jpeg, image/pjpeg, image/pjpeg, application/x-shockwave-flash, application/x-ms-application, application/x-ms-xbap, application/vnd.ms-xpsdocument, application/xaml+xml, application/vnd.ms-excel, application/vnd.ms-powerpoint, application/msword, */*';
$headers[] = 'Accept-Language: ru';
$headers[] = 'User-Agent: Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; Trident/4.0)';
$headers[] = 'Connection: Keep-Alive';
curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

//Установите эту опцию в ненулевое значение, если вы хотите, чтобы PHP завершал работу скрыто, если возвращаемый HTTP-код имеет значение выше 300. По умолчанию страница возвращается нормально с игнорированием кода.
curl_setopt($curl, CURLOPT_FAILONERROR, 1);
//Устанавливаем значение referer - адрес последней активной страницы
curl_setopt($curl, CURLOPT_REFERER, $referer);
//Максимальное время в секундах, которое вы отводите для работы CURL-функций.
curl_setopt($curl, CURLOPT_TIMEOUT, 3);
curl_setopt($curl, CURLOPT_POST, 1); // устанавливаем метод POST
//ответственный момент здесь мы передаем наши переменные
//замените значения your_name и your_pass на соответственные значения Вашей учетной записи
curl_setopt($curl, CURLOPT_POSTFIELDS, "socialAssign=0&Login=$login&Password=$password&EnButton1=%D0%92%D1%85%D0%BE%D0%B4&ddlNetwork=1");
//Установите эту опцию в ненулевое значение, если вы хотите, чтобы шапка/header ответа включалась в вывод.
curl_setopt($curl, CURLOPT_HEADER, 1);
//Внимание, важный момент, сертификатов, естественно, у нас нет, так что все отключаем
curl_setopt ($curl, CURLOPT_SSL_VERIFYPEER, 0);// не проверять SSL сертификат
curl_setopt ($curl, CURLOPT_SSL_VERIFYHOST, 0);// не проверять Host SSL сертификата
curl_setopt ($curl, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);// разрешаем редиректы
$result = curl_exec($curl); // выполняем запрос и записываем в переменную
curl_close($curl); // заканчиваем работу curl
return $result; // Выводим на экран результат выполнения
}

?>






