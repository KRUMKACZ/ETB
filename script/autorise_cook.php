<?php
require_once __DIR__ . '/../function/panelGuard.php';
?>

<!-- Timer -->
<script src="../js/timerCookes.js"></script>

<?php
    $link_db = '../files/data.txt'; // Открываем файл
                                    // Чтение из файла
    $array    = is_readable($link_db) ? file($link_db, FILE_IGNORE_NEW_LINES) : [];
    if (!isset($array[3])) {
        return;
    }
    $login    = $array[0];
    $password = $array[1];
    $aut      = "Login.aspx";
    $url      = $array[3] . $aut;
    $curl     = curl_init(); // инициализируем cURL
                             //Дальше устанавливаем опции запроса в любом порядке
                             //Здесь устанавливаем URL к которому нужно обращаться
    curl_setopt($curl, CURLOPT_URL, $url);
    //устанавливаем наш вариат клиента (браузера) и вид ОС
    //Установите эту опцию в ненулевое значение, если вы хотите, чтобы PHP завершал работу скрыто, если возвращаемый HTTP-код имеет значение выше 300. По умолчанию страница возвращается нормально с игнорированием кода.
    //шлем заголовки

    $headers   = [];
    $headers[] = 'Accept-Language: ru';
    $headers[] = 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/67.0.3396.99 Safari/537.36';
    $headers[] = 'Connection: Keep-Alive';
    curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($curl, CURLOPT_FAILONERROR, 1);
    //Устанавливаем значение referer - адрес последней активной страницы
    curl_setopt($curl, CURLOPT_REFERER, 'https://arena.en.cx/');
    //Максимальное время в секундах, которое вы отводите для работы CURL-функций.
    curl_setopt($curl, CURLOPT_TIMEOUT, 3);
    curl_setopt($curl, CURLOPT_POST, 1); // устанавливаем метод POST
                                         //ответственный момент здесь мы передаем наши переменные
                                         //замените значения your_name и your_pass на соответственные значения Вашей учетной записи
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query([
        'socialAssign' => 0, 'Login' => $login, 'Password' => $password,
        'EnButton1' => 'Вход', 'ddlNetwork' => 1,
    ]));
    //Установите эту опцию в ненулевое значение, если вы хотите, чтобы шапка/header ответа включалась в вывод.
    curl_setopt($curl, CURLOPT_HEADER, 0);

    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 0);                            // Включать вид страницы при создании куков
    curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);                            // разрешаем редиректы
                                                                              //Настойка опций cookie
    curl_setopt($curl, CURLOPT_COOKIEJAR, __DIR__ . '/../files/cookies.txt');  //сохранить куки в файл
    curl_setopt($curl, CURLOPT_COOKIEFILE, __DIR__ . '/../files/cookies.txt'); //считать куки из файла
    $result = curl_exec($curl);                                               // выполняем запрос и записываем в переменную
curl_close($curl);                                                        // заканчиваем работу curl
?>