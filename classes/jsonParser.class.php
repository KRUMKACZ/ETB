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

    public $helpNumOne; // Номер подсказки 
    public $helpNumTwo;
    public $helpNumThree;
    public $helpNumFor;
    public $helpNumFive;

    public $helpOne; // Текст подсказки 
    public $helpTwo;
    public $helpThree;
    public $helpFor;
    public $helpFive;

    public $OwnerLogin; // Имя автора
    public $MessageId; // ID cообщения автора
    public $MessageText; // Сообщение автора

    public function __construct($fileData) // Получаем ссылку на движок
    {
        $fileDataArray = file($fileData, FILE_IGNORE_NEW_LINES); // Вносим данный из файла в массив
        $this->fileDataArray = $fileDataArray; // Записываем массив в свойство класса
        $urlJson = $fileDataArray[2]; // Получаем ссылку на Json движка из массива
        $jsonGet = curl_get($urlJson); // Получаем Json
        $this->json = json_decode($jsonGet); // Декодируем Json и записываем в свойство класса
    }

    public function jsonDecode() // При вызове метода записываем в свойсва класса нужные данные
    {
        $this->LevelName = $this->json->Level->Name; // Имя уровня
        $this->LevelNumber = $this->json->Level->Number; // Номер уровня
        $this->LevelId = $this->json->Level->LevelId;
        $this->Event = $this->json->Event;
        $this->timeout = $this->json->Level->Timeout;
        $this->task = $this->json->Level->Tasks[0]->TaskTextFormatted;
    }

    public function jsonHelps()
    {
        $this->helpNumOne = $this->json->Level->Helps[0]->Number;
        $this->helpNumTwo = $this->json->Level->Helps[1]->Number;
        $this->helpNumThree = $this->json->Level->Helps[2]->Number;
        $this->helpNumFor = $this->json->Level->Helps[3]->Number;
        $this->helpNumFive = $this->json->Level->Helps[4]->Number;

        $this->helpOne = $this->json->Level->Helps[0]->HelpText;
        $this->helpTwo = $this->json->Level->Helps[1]->HelpText;
        $this->helpThree = $this->json->Level->Helps[2]->HelpText;
        $this->helpFor = $this->json->Level->Helps[3]->HelpText;
        $this->helpFive = $this->json->Level->Helps[4]->HelpText;
    }

    public function MessagesAdmin() 
    {
        $messageNum = count($this->json->Level->Messages);
        $messageNum = $messageNum - 1;
        $this->OwnerLogin = $this->json->Level->Messages[$messageNum]->OwnerLogin;
        $this->MessageId = $this->json->Level->Messages[$messageNum]->MessageId;
        $this->MessageText = $this->json->Level->Messages[$messageNum]->MessageText;
    }
}

?>
