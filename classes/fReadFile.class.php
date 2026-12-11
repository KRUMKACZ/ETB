<?php
class fReadFile
{
    public $fReadResult;

    public function __construct(public string $file) {}

    public function read(): void
    {
        $contents = file_get_contents($this->file);
        if ($contents === false) {
            throw new RuntimeException('Не удалось прочитать файл состояния.');
        }
        $this->fReadResult = $contents;
    }
}
