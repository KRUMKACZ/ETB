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
        $this->jsonTelegram = is_string($content) ? json_decode($content) : null; // Декодируем Json и записываем в свойство класса
    }

    public function jsonDecode() // При вызове метода записываем в свойсва класса нужные данные
    {
        $message = $this->jsonTelegram->message ?? null;
        $this->chatId = $message->chat->id ?? null;
        $this->textAttention = is_string($message->text ?? null) ? $message->text : '';
        $this->text = mb_strtolower(trim($this->textAttention), 'UTF-8');
        $this->replyToMessage = $message->reply_to_message ?? null;
        $this->newUser = $message->new_chat_participant->first_name ?? null;
        $this->exitUser = $message->left_chat_member->first_name ?? null;
        $this->replyToMessageId = $message->message_id ?? null;
    }

}


?>
