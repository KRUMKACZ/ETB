<?php
class fReadFile
{
    public $file; // Адрес файла
    public $fReadResult; // Результат чтения файла

    public function __construct($fileLink)
    {
        $this->file = $fileLink; // Записываем путь к файлу в переменную
    }

    public function read()
    {
        if (file_get_contents($this->file) === FALSE) { // Получаем содержиме файла и проверяем на пустоту
            echo "Не могу прочитать файл ($this->file)";
            exit;
        }
        $this->fReadResult = file_get_contents($this->file); // Записываем результат чтения в переменную
    }

}

?>
