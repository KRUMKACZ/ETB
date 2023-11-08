<?php
class writeLogFile
{
    public $fp; // Соединение с файлом
    public $file; // Адрес файла

    public function __construct($file)
    {
        $this->file = $file; // Устанавливаем переменную с адресом
        if(!is_writable($this->file)) { // Проверка возможности записи файла
            $this->fp = fopen($this->file, 'a') or die('can\'t open file'); // Создаем новый файл при его отсутствии
        }

        $this->fp = fopen($this->file, 'a'); // Открываем соединение с файлом и возможностью записи
    }

    public function __destruct()
    {
        fclose($this->fp); // Закрываем соединения с файлом
    }

    public function write($text) // Передаем переменную для записи
    {
        if (fwrite($this->fp, $text . "\n") === FALSE) { // Перезаписываем файл получеными данными
            echo "Не могу произвести запись в файл ($this->file)";
            exit;
        }
    }

}

?>