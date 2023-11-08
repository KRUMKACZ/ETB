<?php
class jsonParser
{
    public $fileDataArray; // Массив данных из файла
    public $json; // Декодированный Json массив движка
    public $LevelName; // Имя уровня
    public $LevelNumber; // Номер уровня
    public $LevelId; //
    public $Event; // Состояние движка
    public $timeout; // Время на уровень
    public $task; // Задание

    public $ownerLogin; // Имя автора
    public $messageId; // ID cообщения автора
    public $messageText; // Сообщение автора

    public $countHints; // Кол-во подсказок в уровне
    public $hasAnswerBlockRule; // Блокировка движка

    public $formatText; // Отформатированный текст задания
    public $urlImage; // Ссылки на картинки из задания (массив)
    public $countURLimage; // Ко-во картинок
    public $coordinates; // Ко-во картинок

    private $vowels = array("<br/>", "<br>");



    public function __construct($fileData) // Получаем ссылку на движок
    {
        $fileDataArray = file($fileData, FILE_IGNORE_NEW_LINES); // Вносим данный из файла в массив
        $this->fileDataArray = $fileDataArray; // Записываем массив в свойство класса
        $urlJson = $fileDataArray[2]; // Получаем ссылку на Json движка из массива
        $jsonGet = curl_get($urlJson); // Получаем Json
        $this->json = json_decode($jsonGet); // Декодируем Json и записываем в свойство класса
        if (is_array($this->json->Level->Helps) or is_object($this->json->Level->Helps)) {
            $this->countHints = count($this->json->Level->Helps); // Кол-во подсказок в уровне
        }
    }

    public function jsonDecode() // При вызове метода записываем в свойсва класса нужные данные
    {
        $this->LevelName = $this->json->Level->Name; // Имя уровня
        $this->LevelNumber = $this->json->Level->Number; // Номер уровня
        $this->LevelId = $this->json->Level->LevelId;
        $this->Event = $this->json->Event;
        $this->timeout = $this->json->Level->Timeout;
        $this->hasAnswerBlockRule = $this->json->Level->HasAnswerBlockRule;
        $this->task = $this->json->Level->Tasks[0]->TaskTextFormatted;
    }


    public function jsonHelps($linkFileHelp, $chatId)
    {

       if ($this->countHints > 0) 
       {
            $readFileHelps = new fReadFile($linkFileHelp); // Создаем новый обьект
            $readFileHelps->read(); // Вызываем метод считывания файла

            for ($i = 0; $i < $this->countHints; $i++) 
            {
                if ($this->json->Level->Helps[$i]->HelpText == true and $this->json->Level->Helps[$i]->Number > $readFileHelps->fReadResult) 
                {
                    $fileWrite = new fWriteDb($linkFileHelp);
                    $fileWrite->write($this->json->Level->Helps[$i]->Number);

                    $this->formatText($this->json->Level->Helps[$i]->HelpText); // Вызываем метод форматирования

                    $numHelp = $i + 1;
                    $hintText = "🚑 <b>#Подсказка $numHelp</b> \n $this->formatText";
                    sendInChat($chatId, $hintText);

                    if ($this->coordinates[0]) 
                    {
                        sendInChat($chatId, $this->coordinates[0]); // Отправка координат в чат
                    }
                    
                    exit();
                }
            }
        } 

    }


    public function messagesAdmin() 
    {
        if ($this->json->Level != NULL) {
        $messageNum = count($this->json->Level->Messages);
        $messageNum = $messageNum - 1;
        $this->ownerLogin = $this->json->Level->Messages[$messageNum]->OwnerLogin;
        $this->messageId = $this->json->Level->Messages[$messageNum]->MessageId;
        $this->messageText = $this->json->Level->Messages[$messageNum]->MessageText;
        }
    }


    public function formatText($textForFormat) 
    {

        $filtrImage = '|<img.*?src=["\']*([\S]+)["\'].*?>|si'; // #<img.*?src=["\']*([\S]+)["\'].*? // >#si
        preg_match_all($filtrImage, $textForFormat, $this->urlImage); // Парсим ссылки на картинку из текста
        $this->countURLimage = count($this->urlImage[1]); // Подсчтитываем кол-во картинок в тексте

        $searchCoordinates = "/([0-9]{2,3}\.[0-9]{4,6})(\S?)(\s{1,3})([0-9]{2,3}\.[0-9]{4,6})/";
        preg_match($searchCoordinates, $textForFormat, $this->coordinates); // Поиск координт в тексте

        $filtrGeoTeg = '|<a.href=[\'"]geo:[\s\S]+[\'"].?>[\s\S]+</a>|siU';
        $localText = preg_replace($filtrGeoTeg, "📌 GeoURL", $textForFormat); // Заменяем геотеги в тексте

        $localText = preg_replace("|<img[\s\S]+>|iU", " 🏞 ", $localText); // Заменяем картинки в тексте
        $localText = strip_tags($localText, '<br><b><a>'); // Удаляем все теги кроме указанных

        $localText = str_replace($this->vowels, "\n", $localText);
        if ($this->countURLimage == 1) {
           $this->formatText = $localText . "\n" . $this->urlImage[1][0];
        } else {
           $this->formatText = $localText . "\n";
        }

    }


}


?>
