<?php
class fWriteDb
{
    public function __construct(public string $file) {}

    public function write(string $text): void
    {
        if (file_put_contents($this->file, $text, LOCK_EX) !== strlen($text)) {
            throw new RuntimeException('Не удалось записать состояние.');
        }
    }

    public function writeArray(array $date): void
    {
        $this->write(implode("\r\n", array_map('trim', $date)) . "\r\n");
    }
}
