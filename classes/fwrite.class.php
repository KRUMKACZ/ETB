<?php
class fWriteDb
{
    public $fp; // Соединение с файлом
    public $file; // Адрес файла

    public function __construct($file)
    {
        $this->file = $file; // Устанавливаем переменную с адресом
        if(!is_writable($this->file)) { // Проверка возможности записи файла
            echo "Файл {$this->file} недоступен для записи";
            exit;
        }
        $this->fp = fopen($this->file, 'w+'); // Открываем соединение с файлом и возможностью записи
    }

    public function __destruct()
    {
        fclose($this->fp); // Закрываем соединения с файлом
    }

    public function write($text) // Передаем переменную для записи
    {
        if (fwrite($this->fp, $text) === FALSE) { // Перезаписываем файл получеными данными
            echo "Не могу произвести запись в файл ($this->file)";
            exit;
        }
    }

        public function writeArray($date) // Передаем переменную для записи
        {
            if (!$this->fp or !$date) { // Перезаписываем файл получеными данными
                echo "Не могу произвести запись в файл ($this->file)";
                exit;
            } else {
             foreach ($date as $output) {
                fwrite($this->fp, trim($output)."\r\n");
            }
        }
    }

}

?>