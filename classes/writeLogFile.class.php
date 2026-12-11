<?php
class writeLogFile
{
    public function __construct(public string $file) {}

    public function write(string $text): void
    {
        if (file_put_contents($this->file, $text . "\n", FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Не удалось дополнить журнал.');
        }
    }
}
