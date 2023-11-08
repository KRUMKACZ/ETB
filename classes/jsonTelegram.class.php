<?php
class jsonTelegram
{
    public $jsonTelegram; // Декодируем json сообщения
    public $chatId; // Получаем ID чата откуда была отправлена команда
    public $text; // Текст сообщения
    public $textAttention; // Получаем сообщения для проверки на INFO чат
    public $replyToMessage; // Проверка кода на цитирование
    public $newUser; // Получаем имя вошедшего в чат
    public $exitUser; // Получаем имя вышедшего из чата 
    public $replyToMessageId; // ID цитируемого ботом сообщения


    public function __construct($content) // Получаем ссылку на движок
    {
        $this->jsonTelegram = json_decode($content); // Декодируем Json и записываем в свойство класса
    }

    public function jsonDecode() // При вызове метода записываем в свойсва класса нужные данные
    {
        $this->chatId = $this->jsonTelegram->message->chat->id; // ID чата

        $text = trim($this->jsonTelegram->message->text); // Обрезаем проблеы по краям сообщения
        $text = mb_strtolower($text, 'UTF-8'); // Переводим команду в нижний регистр
        $this->text = $text; // Присваеваем значение переменной обьекта

        $this->textAttention = $this->jsonTelegram->message->text; // Получаем сообщения для проверки на INFO чат
        $this->replyToMessage = $this->jsonTelegram->message->reply_to_message; // Проверка кода на цитирование
        $this->newUser = $this->jsonTelegram->message->new_chat_participant->first_name; // Получаем имя вошедшего в чат
        $this->exitUser = $this->jsonTelegram->message->left_chat_member->first_name; // Получаем имя вышедшего из чата 
        $this->replyToMessageId = $this->jsonTelegram->message->message_id; // ID цитируемого ботом сообщения
    }

}


?>
