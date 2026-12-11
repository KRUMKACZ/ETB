<?php
class writeLogFile
{
    public $fp; // Соединение с файлом
    public $file; // Адрес файла

    public function __construct($file) {
    if (empty($file)) {
        die("Ошибка: Путь к файлу лога не указан!");
    }
    $this->file = $file;
    
    if (!is_writable($this->file)) { 
        $this->fp = fopen($this->file, 'a') or die("Ошибка: Не могу открыть файл ($this->file)");
    }

    $this->fp = fopen($this->file, 'a'); // Открываем соединение с файлом и возможностью записи
    }

    public function __destruct()
    {
        fclose($this->fp); // Закрываем соединения с файлом
    }

    public function write($text) // Передаем переменную для записи
    {
        if (fwrite($this->fp, $text . "\n") === false) { // Перезаписываем файл получеными данными
            echo "Не могу произвести запись в файл ($this->file)";
            exit;
        }
    }

}

?>